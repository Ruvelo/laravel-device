<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Detection\BotList;
use Ruvelo\Device\Detection\Bots;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Device;
use Ruvelo\Device\Exceptions\DeviceException;
use Ruvelo\Device\Exceptions\InvalidBotList;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\TestCase;

final class BotListTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/device-bots-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->directory);
        BotList::usePath($this->directory.'/bots.json');
        $this->app->make(Detector::class)->flush();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        BotList::usePath(null);

        parent::tearDown();
    }

    public function test_the_published_file_matches_the_built_in_list(): void
    {
        $file = __DIR__.'/../../resources/bots.json';
        $json = (string) file_get_contents($file);

        $this->assertSame(BotList::builtIn()->toJson(), $json, 'resources/bots.json is out of date: run `composer bots`.');
        $this->assertSame(hash('sha256', $json).'  bots.json', trim((string) file_get_contents($file.'.sha256')));
        $this->assertSame(BotList::BUILT_IN_VERSION, json_decode($json, true)['version']);
    }

    public function test_the_built_in_list_survives_its_own_format(): void
    {
        $list = BotList::fromJson(BotList::builtIn()->toJson(), 'test');

        $this->assertEquals(Bots::builtInRules(), $list->rules);
        $this->assertSame(0, $list->skipped);
    }

    public function test_compiled_matching_gives_what_one_rule_at_a_time_does(): void
    {
        $list = BotList::builtIn();
        $userAgents = array_column(require __DIR__.'/../Fixtures/user-agents.php', 0);

        // A later rule matching earlier in the string must not win over an earlier rule.
        $userAgents[] = 'Feedly/1.0 (+http://www.feedly.com/fetcher.html; like FeedFetcher-Google)';
        $userAgents[] = 'Twitterbot/1.0 facebookexternalhit/1.1';
        $userAgents[] = 'curl/8.5.0 Googlebot/2.1';
        $userAgents[] = "Mozilla/5.0\nGPTBot/1.3";

        foreach ($userAgents as $userAgent) {
            $this->assertSame(self::oneAtATime($list, $userAgent), $list->match($userAgent), $userAgent);
        }
    }

    public function test_patterns_that_cannot_share_a_regex_still_match_in_order(): void
    {
        $list = new BotList('2026.12.24', [
            ['(?<name>Alpha)', 'Alpha', BotCategory::Other],
            ['(?<name>Beta)', 'Beta', BotCategory::Other], // the same group name: the chunk can't compile
            ['(Ga)mma\\1', 'Gamma', BotCategory::Other],  // a backreference
            ['Delta', 'Delta', BotCategory::Other],
        ]);

        $this->assertSame('Beta', $list->match('Beta Delta')['name'] ?? null);
        $this->assertSame('Gamma', $list->match('Delta GammaGa')['name'] ?? null);
        $this->assertSame('Delta', $list->match('Delta Gamma')['name'] ?? null);
        $this->assertNull($list->match('Epsilon'));
    }

    public function test_the_built_in_list_is_used_without_a_download(): void
    {
        $this->assertSame('built-in', BotList::active()->source);
        $this->assertSame(Bots::builtInRules(), Bots::rules());
    }

    public function test_a_newer_download_is_used_and_an_older_one_is_not(): void
    {
        $this->store($this->withExtraRule('2999.01.01'));
        $device = Device::fromUserAgent('Mozilla/5.0 (compatible; NewAiCrawler/1.0)');

        $this->assertSame('2999.01.01', BotList::active()->version);
        $this->assertSame('NewAiCrawler', $device->botName);
        $this->assertSame(BotCategory::AiCrawler, $device->botCategory);

        $this->store($this->withExtraRule('2000.01.01'));
        BotList::flush();

        $this->assertSame('built-in', BotList::active()->source);
    }

    public function test_a_stored_list_that_takes_people_for_bots_is_refused_when_loaded(): void
    {
        Log::spy();

        // Passes the download canaries of 1.2, but would make Instagram's in-app browser a bot.
        $data = BotList::builtIn()->toArray();
        $data['version'] = '2999.01.01';
        array_unshift($data['rules'], ['pattern' => 'Instagram', 'name' => 'Instagram', 'category' => 'social']);
        $this->store((string) json_encode($data));

        $this->assertSame('built-in', BotList::active()->source);
        $this->assertFalse(Device::fromUserAgent('Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 400.0.0.37.75 (iPhone15,3; iOS 18_6; en_US; en; scale=3.00; 1290x2796; 789654321)')->isBot);
        $this->assertStringContainsString('Instagram', (string) BotList::refusal());

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'not using the stored bot list'));

        // Once a day, not on every request.
        BotList::flush();
        BotList::active();
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_a_stored_list_is_checked_once_per_content_where_there_is_a_cache(): void
    {
        $json = $this->withExtraRule('2999.01.01');
        $this->store($json);

        $this->assertSame('2999.01.01', BotList::active()->version);
        $this->assertTrue(Cache::get('device:bot-list-checked:'.Detector::RULES_VERSION.':'.hash('xxh128', $json)));
    }

    public function test_an_older_stored_list_is_not_checked_or_reported(): void
    {
        Log::spy();

        $data = BotList::builtIn()->toArray();
        $data['version'] = '2000.01.01';
        array_unshift($data['rules'], ['pattern' => 'Instagram', 'name' => 'Instagram', 'category' => 'social']);
        $this->store((string) json_encode($data));

        $this->assertSame('built-in', BotList::active()->source);
        $this->assertNull(BotList::refusal());
        Log::shouldNotHaveReceived('warning');
    }

    public function test_a_broken_file_falls_back_to_the_built_in_list(): void
    {
        file_put_contents($this->directory.'/bots.json', '{"schema": 1, "version": "2999.01.01", "rules": [');
        BotList::flush();

        $this->assertSame('built-in', BotList::active()->source);
        $this->assertTrue(Device::fromUserAgent(UserAgents::GPTBOT)->isAiBot());
    }

    public function test_answers_are_cached_per_bot_list_version(): void
    {
        $ua = 'Mozilla/5.0 (compatible; NewAiCrawler/1.0)';
        $this->assertSame(BotCategory::Other, Device::fromUserAgent($ua)->botCategory);

        $this->store($this->withExtraRule('2999.01.01'));
        BotList::flush();

        // Same Detector, same process: the new version gives a new cache key.
        $this->assertSame(BotCategory::AiCrawler, Device::fromUserAgent($ua)->botCategory);
    }

    public function test_unknown_categories_are_skipped_not_misfiled(): void
    {
        $data = BotList::builtIn()->toArray();
        $data['rules'][] = ['pattern' => 'FutureBot', 'name' => 'FutureBot', 'category' => 'some-new-category'];

        $list = BotList::fromArray($data, 'test');

        $this->assertSame(1, $list->skipped);
        $this->assertCount(count(Bots::builtInRules()), $list->rules);
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidLists')]
    public function test_invalid_lists_are_refused(array $change, string $message): void
    {
        $data = array_merge(BotList::builtIn()->toArray(), $change);

        try {
            BotList::fromArray($data, 'test');
            $this->fail('The list was accepted.');
        } catch (InvalidBotList $e) {
            $this->assertInstanceOf(DeviceException::class, $e);
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidLists(): iterable
    {
        yield 'another schema' => [['schema' => 2], 'schema 2'];
        yield 'no version' => [['version' => 'latest'], 'version'];
        yield 'no rules' => [['rules' => []], 'non-empty list'];
        yield 'a broken pattern' => [['rules' => [['pattern' => 'Bot(', 'name' => 'x', 'category' => 'other']]], 'invalid pattern'];
        yield 'a delimiter in a pattern' => [['rules' => [['pattern' => 'x~e', 'name' => 'x', 'category' => 'other']]], 'invalid pattern'];
        yield 'no name' => [['rules' => [['pattern' => 'x', 'name' => '', 'category' => 'other']]], 'invalid name'];
        yield 'Googlebot missing' => [['rules' => [['pattern' => 'GPTBot', 'name' => 'GPTBot', 'category' => 'ai-crawler']]], 'Googlebot'];
        yield 'everything is a bot' => [['rules' => [['pattern' => 'Mozilla', 'name' => 'Mozilla', 'category' => 'search']]], 'instead of'];
        yield 'an in-app browser is a bot' => [['rules' => [['pattern' => 'Pinterest/', 'name' => 'Pinterestbot', 'category' => 'social'], ...BotList::builtIn()->toArray()['rules']]], '[Pinterest/iOS]'];
    }

    public function test_oversized_and_non_json_files_are_refused(): void
    {
        $this->expectException(InvalidBotList::class);

        BotList::fromJson(str_repeat(' ', BotList::MAX_BYTES + 1), 'test');
    }

    private function withExtraRule(string $version): string
    {
        $data = BotList::builtIn()->toArray();
        $data['version'] = $version;
        array_unshift($data['rules'], ['pattern' => 'NewAiCrawler', 'name' => 'NewAiCrawler', 'category' => 'ai-crawler']);

        return (string) json_encode($data);
    }

    private function store(string $json): void
    {
        file_put_contents($this->directory.'/bots.json', $json);
        BotList::flush();
    }

    /** @return array{name: string, category: BotCategory, token: string}|null */
    private static function oneAtATime(BotList $list, string $userAgent): ?array
    {
        foreach ($list->rules as [$pattern, $name, $category]) {
            if (preg_match('~'.$pattern.'~i', $userAgent, $match)) {
                return ['name' => $name, 'category' => $category, 'token' => rtrim($match[0], '/ ')];
            }
        }

        return null;
    }
}
