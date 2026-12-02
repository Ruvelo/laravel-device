<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Concerns;

use Illuminate\Support\Facades\Http;
use Ruvelo\Device\Bots\BotVerifier;
use Ruvelo\Device\Bots\DnsResolver;
use Ruvelo\Device\Bots\RangeStore;
use Ruvelo\Device\Testing\FakeDns;

/**
 * Points the range store at a temporary file and fakes the operators' files.
 */
trait FakesBotRanges
{
    protected string $rangesPath;

    protected function setUpBotRanges(): void
    {
        $this->rangesPath = sys_get_temp_dir().'/device-bot-ranges-'.bin2hex(random_bytes(6)).'.php';
        config()->set('device.bots.verification.ranges_path', $this->rangesPath);
        $this->refreshVerifier();
    }

    protected function tearDownBotRanges(): void
    {
        @unlink($this->rangesPath);
    }

    protected function refreshVerifier(): void
    {
        $this->app->forgetInstance(RangeStore::class);
        $this->app->forgetInstance(BotVerifier::class);
    }

    protected function fakeDns(FakeDns $dns): FakeDns
    {
        $this->app->instance(DnsResolver::class, $dns);
        $this->refreshVerifier();

        return $dns;
    }

    /** Fake every source: Google's common crawlers, OpenAI's GPTBot, Anthropic's list; the rest 404. */
    protected function fakeOperatorFiles(): void
    {
        $json = fn (array $prefixes): array => ['creationTime' => '2026-12-01T00:00:00', 'prefixes' => $prefixes];

        Http::fake([
            'developers.google.com/static/crawling/ipranges/common-crawlers.json' => Http::response($json([
                ['ipv4Prefix' => '66.249.64.0/27'],
                ['ipv6Prefix' => '2001:4860:4801:10::/64'],
            ])),
            'openai.com/gptbot.json' => Http::response($json([['ipv4Prefix' => '132.196.86.0/24']])),
            'claude.com/crawling/bots.json' => Http::response($json([['ipv4Prefix' => '216.73.216.0/22']])),
            '*' => Http::response('Not found', 404),
        ]);
    }

    protected function syncRanges(): void
    {
        $this->fakeOperatorFiles();
        $this->artisan('device:sync-bot-ranges')->run();
        $this->refreshVerifier();
    }
}
