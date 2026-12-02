<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\Device\Bots\RangeParser;
use UnexpectedValueException;

final class RangeParserTest extends TestCase
{
    public function test_it_reads_the_google_json_shape(): void
    {
        $json = '{"creationTime": "2026-12-02T15:46:15.000000", "prefixes": [{"ipv6Prefix": "2001:4860:4801:10::/64"}, {"ipv4Prefix": "66.249.64.0/27"}, {"ipv4Prefix": "bogus"}, "junk"]}';

        $this->assertSame(['2001:4860:4801:10::/64', '66.249.64.0/27'], RangeParser::parse($json, 'json'));
    }

    public function test_it_reads_aws_style_keys(): void
    {
        $json = '{"prefixes": [{"ip_prefix": "3.81.245.78/32"}, {"ipv6_prefix": "2600:1f18::/36"}]}';

        $this->assertSame(['3.81.245.78/32', '2600:1f18::/36'], RangeParser::parse($json, 'json'));
    }

    public function test_it_reads_json_printed_in_a_page_and_nothing_else(): void
    {
        $html = <<<'HTML'
            <html><script>var user = { ipAddress: "79.116.24.67" };</script>
            <p>Our crawler uses these addresses, last seen from 10.0.0.1:</p>
            <pre><code>{ &quot;prefixes&quot;: [ { "ip_prefix": "100.24.190.202/32" }, { "ipv4Prefix": "184.192.236.194" } ] }</code></pre>
            </html>
            HTML;

        $this->assertSame(['100.24.190.202/32', '184.192.236.194/32'], RangeParser::parse($html, 'html'));
    }

    public function test_it_reads_one_service_of_a_sail_file(): void
    {
        $sail = <<<'TOML'
            schema        = "draft-kelley-webbotauth-sail-00"
            expires_after = 3600  # seconds

            [[prefix_sets]]
            name          = "agentic-browser-use"
            # a comment
            ipv4_prefixes = [
              "136.71.21.147",
              "34.31.25.0/24",
            ]
            ipv6_prefixes = ["2001:db8::/48"]

            [[prefix_sets]]
            name          = "other"
            ipv4_prefixes = ["198.51.100.0/24"]

            [[services]]
            name        = "Claude-Agent"
            prefix_sets = ["agentic-browser-use"]

            [[services]]
            name        = "Something-Else"
            prefix_sets = ["other"]
            TOML;

        $this->assertSame(['136.71.21.147/32', '34.31.25.0/24', '2001:db8::/48'], RangeParser::parse($sail, 'sail', 'Claude-Agent'));
        $this->assertSame(['198.51.100.0/24'], RangeParser::parse($sail, 'sail', 'Something-Else'));
    }

    public function test_a_file_without_prefixes_is_refused(): void
    {
        $this->expectException(UnexpectedValueException::class);

        RangeParser::parse('<html>Maintenance</html>', 'json');
    }
}
