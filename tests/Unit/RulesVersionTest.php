<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\Device\Detector;

/**
 * Cached answers are keyed by Detector::RULES_VERSION, so it must change
 * whenever detection can give another answer. This pins it to a hash of the
 * code that decides: comments and whitespace don't count, everything else does.
 */
final class RulesVersionTest extends TestCase
{
    /** RULES_VERSION => the hash of the detection code it was released with. */
    private const PINNED = [
        '1.3.0' => '7951be3ee0eda4e76abcebca43c783a5ec600f766bd54ca4663c83cd7b086103',
    ];

    public function test_rules_version_is_bumped_when_detection_changes(): void
    {
        $hash = self::hash();

        $this->assertArrayHasKey(Detector::RULES_VERSION, self::PINNED, "Pin Detector::RULES_VERSION here: '".Detector::RULES_VERSION."' => '{$hash}'.");
        $this->assertSame(
            self::PINNED[Detector::RULES_VERSION],
            $hash,
            "src/Detection or Device.php changed: bump Detector::RULES_VERSION and pin it here with '{$hash}', so cached answers are recomputed.",
        );
    }

    public function test_pinned_versions_are_distinct(): void
    {
        $this->assertSame(array_unique(self::PINNED), self::PINNED);
    }

    public static function hash(): string
    {
        $files = glob(__DIR__.'/../../src/Detection/*.php') ?: [];
        $files[] = __DIR__.'/../../src/Device.php';
        sort($files);

        $code = '';
        foreach ($files as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
                    continue;
                }

                $code .= is_array($token) ? $token[1] : $token;
            }
            $code .= "\n".basename($file)."\n";
        }

        return hash('sha256', $code);
    }
}
