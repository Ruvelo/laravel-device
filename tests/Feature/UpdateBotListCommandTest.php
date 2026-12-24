<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Ruvelo\Device\Detection\BotList;
use Ruvelo\Device\Device;
use Ruvelo\Device\Tests\TestCase;

final class UpdateBotListCommandTest extends TestCase
{
    private const URL = 'https://raw.githubusercontent.com/Ruvelo/laravel-device/main/resources/bots.json';

    private string $directory;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->directory = sys_get_temp_dir().'/device-update-'.bin2hex(random_bytes(4));
        $app['config']->set('device.bot_list.path', $this->directory.'/bots.json');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        BotList::usePath(null);

        parent::tearDown();
    }

    public function test_a_newer_list_is_downloaded_checked_and_used(): void
    {
        $this->fake($this->newerList());

        $this->artisan('device:update')
            ->expectsOutputToContain('Stored bot list version 2999.01.01')
            ->assertSuccessful();

        $this->assertFileExists($this->directory.'/bots.json');
        $this->assertSame('2999.01.01', BotList::active()->version);
        $this->assertSame('NewAiCrawler', Device::fromUserAgent('Mozilla/5.0 (compatible; NewAiCrawler/1.0)')->botName);
        Http::assertSentCount(2);
    }

    public function test_the_same_version_is_not_stored_again(): void
    {
        $this->fake(BotList::builtIn()->toJson());

        $this->artisan('device:update')->expectsOutputToContain('Already up to date')->assertSuccessful();

        $this->assertFileDoesNotExist($this->directory.'/bots.json');
    }

    public function test_force_stores_it_anyway_but_the_newer_built_in_list_stays_in_use(): void
    {
        $this->fake(BotList::builtIn()->toJson());

        $this->artisan('device:update --force')->expectsOutputToContain('stays in use')->assertSuccessful();

        $this->assertFileExists($this->directory.'/bots.json');
        $this->assertSame('built-in', BotList::active()->source);
    }

    public function test_a_checksum_mismatch_keeps_the_current_list(): void
    {
        Http::fake([
            self::URL => Http::response($this->newerList()),
            self::URL.'.sha256' => Http::response(str_repeat('0', 64).'  bots.json'),
        ]);

        $this->artisan('device:update')->expectsOutputToContain('SHA-256')->assertFailed();

        $this->assertFileDoesNotExist($this->directory.'/bots.json');
        $this->assertSame('built-in', BotList::active()->source);
    }

    public function test_server_errors_keep_the_current_list(): void
    {
        Http::fake([self::URL => Http::response('nope', 503)]);

        $this->artisan('device:update')->expectsOutputToContain('HTTP 503')->assertFailed();
        $this->assertFileDoesNotExist($this->directory.'/bots.json');
    }

    public function test_an_invalid_list_with_a_valid_checksum_is_refused(): void
    {
        $this->fake('{"schema": 1, "version": "2999.01.01", "rules": [{"pattern": "Mozilla", "name": "x", "category": "search"}]}');

        $this->artisan('device:update')->expectsOutputToContain("can't be used")->assertFailed();
        $this->assertFileDoesNotExist($this->directory.'/bots.json');
    }

    public function test_a_previous_download_survives_a_failed_update(): void
    {
        $json = $this->newerList();
        Http::fake([
            self::URL.'.sha256' => Http::response(hash('sha256', $json)),
            self::URL => Http::sequence()->push($json)->push('', 500),
        ]);

        $this->artisan('device:update')->assertSuccessful();
        $this->artisan('device:update')->assertFailed();

        BotList::flush();
        $this->assertSame('2999.01.01', BotList::active()->version);
    }

    public function test_only_https_urls(): void
    {
        $this->artisan('device:update --url=http://example.com/bots.json')->expectsOutputToContain('https://')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_reset_goes_back_to_the_built_in_list(): void
    {
        $this->fake($this->newerList());
        $this->artisan('device:update')->assertSuccessful();

        $this->artisan('device:update --reset')->expectsOutputToContain(BotList::BUILT_IN_VERSION)->assertSuccessful();

        $this->assertFileDoesNotExist($this->directory.'/bots.json');
        $this->assertSame('built-in', BotList::active()->source);
    }

    public function test_status(): void
    {
        $this->artisan('device:update --status')->expectsOutputToContain(BotList::BUILT_IN_VERSION)->assertSuccessful();
        Http::assertNothingSent();
    }

    public function test_status_says_when_the_stored_list_is_refused(): void
    {
        $data = BotList::builtIn()->toArray();
        $data['version'] = '2999.01.01';
        array_unshift($data['rules'], ['pattern' => 'SamsungBrowser', 'name' => 'Oops', 'category' => 'other']);
        File::ensureDirectoryExists($this->directory);
        file_put_contents($this->directory.'/bots.json', json_encode($data));
        BotList::flush();

        $this->artisan('device:update --status')
            ->expectsOutputToContain('refused')
            ->expectsOutputToContain('SamsungBrowser')
            ->assertSuccessful();
    }

    private function newerList(): string
    {
        $data = BotList::builtIn()->toArray();
        $data['version'] = '2999.01.01';
        array_unshift($data['rules'], ['pattern' => 'NewAiCrawler', 'name' => 'NewAiCrawler', 'category' => 'ai-crawler']);

        return (string) json_encode($data);
    }

    private function fake(string $json): void
    {
        Http::fake([
            self::URL => Http::response($json),
            self::URL.'.sha256' => Http::response(hash('sha256', $json)."  bots.json\n"),
        ]);
    }
}
