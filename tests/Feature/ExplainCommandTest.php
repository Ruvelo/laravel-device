<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\TestCase;

final class ExplainCommandTest extends TestCase
{
    private const ANDROID_TABLET = 'Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    public function test_it_names_the_rule_behind_each_step(): void
    {
        $this->artisan('device:explain', ['user-agent' => UserAgents::IPHONE])
            ->expectsOutputToContain('iPhone')
            ->expectsOutputToContain('rule `')
            ->expectsOutputToContain('none sent')
            ->assertSuccessful();

        $this->assertContains(['Device type', 'phone, from iOS: "iPad" or "iPod" in the User-Agent, an iPhone otherwise'], app(Detector::class)->explain(UserAgents::IPHONE)['steps']);
    }

    public function test_it_names_the_bot_rule_its_category_and_operator(): void
    {
        Artisan::call('device:explain', ['user-agent' => UserAgents::GOOGLEBOT_SMARTPHONE]);
        $output = Artisan::output();

        $this->assertStringContainsString('Googlebot (search), rule `Googlebot', $output);
        $this->assertStringContainsString('Google, checked by its published IP ranges or reverse DNS', $output);
        $this->assertStringContainsString('Form factor', $output);
        $this->assertStringContainsString('phone, from Android with "Mobile"', $output);
    }

    public function test_hints_are_applied_and_say_why(): void
    {
        Artisan::call('device:explain', [
            'user-agent' => self::ANDROID_TABLET,
            '--hint' => ['Sec-CH-UA="Google Chrome";v="131"', 'Sec-CH-UA-Mobile=?0', 'Sec-CH-UA-Platform="Android"'],
        ]);
        $output = Artisan::output();

        $this->assertStringContainsString('brand Chrome', $output);
        $this->assertStringContainsString('Sec-CH-UA-Mobile is ?0', $output);
    }

    public function test_it_says_when_hints_are_ignored_for_an_in_app_browser(): void
    {
        $explained = app(Detector::class)->explain(UserAgents::INSTAGRAM_IPHONE, [
            'Sec-CH-UA' => '"Chromium";v="131", "Android WebView";v="131"',
        ]);

        $this->assertSame('Instagram', $explained['device']->browser->name);
        $this->assertContains(['Client Hints', 'brand Android WebView ignored: the User-Agent names an in-app browser, Instagram, and hints only name its web view'], $explained['steps']);
    }

    public function test_it_says_when_hints_are_switched_off(): void
    {
        config()->set('device.client_hints.read', false);
        app()->forgetInstance(Detector::class);

        $explained = app(Detector::class)->explain(self::ANDROID_TABLET, ['Sec-CH-UA-Mobile' => '?1']);

        $this->assertSame('tablet', $explained['device']->type->value);
        $this->assertContains(['Client Hints', 'ignored: device.client_hints.read is off'], $explained['steps']);
    }

    public function test_the_device_is_what_detection_gives(): void
    {
        foreach ([UserAgents::IPHONE, UserAgents::GOOGLEBOT_SMARTPHONE, UserAgents::CLAUDE_USER, self::ANDROID_TABLET, ''] as $userAgent) {
            $this->assertEquals(
                app(Detector::class)->fromUserAgent($userAgent)->toArray(),
                app(Detector::class)->explain($userAgent)['device']->toArray(),
            );
        }
    }

    public function test_json_output(): void
    {
        Artisan::call('device:explain', ['user-agent' => UserAgents::IPHONE, '--json' => true]);
        $json = json_decode(Artisan::output(), true);

        $this->assertSame('phone', $json['device']['type']);
        $this->assertSame('Browser', $json['steps'][1]['step']);
    }

    public function test_a_hint_must_be_name_equals_value(): void
    {
        $this->artisan('device:explain', ['user-agent' => UserAgents::IPHONE, '--hint' => ['Sec-CH-UA-Mobile']])
            ->expectsOutputToContain("isn't Name=value")
            ->assertFailed();
    }
}
