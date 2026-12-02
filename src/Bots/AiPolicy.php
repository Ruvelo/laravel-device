<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Ruvelo\Device\BotCategory;

/**
 * Reads the device.ai config and decides what to do with a bot: allow it,
 * block it, or throttle it. The same rules feed the middleware and the
 * generated robots.txt.
 *
 * Policies are "allow", "block", "throttle" (device.ai.throttle requests a
 * minute) or "throttle:30". They are looked up by bot name (device.ai.bots),
 * then by category (device.ai.policies, keyed by BotCategory value), then
 * "others", and default to "allow".
 */
final class AiPolicy
{
    public const ALLOW = 'allow';

    public const BLOCK = 'block';

    public const THROTTLE = 'throttle';

    /**
     * @param  array<array-key, mixed>  $policies  Category value (or "others") => policy
     * @param  array<array-key, mixed>  $bots  Bot name => policy
     * @param  bool|list<string>  $onlyVerified  Categories (or all, when true) where a spoofed bot is blocked
     */
    public function __construct(
        private readonly array $policies = [],
        private readonly array $bots = [],
        private readonly bool|array $onlyVerified = false,
        private readonly int $throttle = 60,
    ) {}

    /** @param  array<array-key, mixed>  $config  The device.ai config */
    public static function fromConfig(array $config): self
    {
        $onlyVerified = $config['only_verified'] ?? false;

        return new self(
            is_array($config['policies'] ?? null) ? $config['policies'] : [],
            is_array($config['bots'] ?? null) ? $config['bots'] : [],
            is_array($onlyVerified) ? array_values(array_filter($onlyVerified, 'is_string')) : (bool) $onlyVerified,
            max(1, (int) ($config['throttle'] ?? 60)),
        );
    }

    /**
     * What to do with a request from this bot.
     *
     * @return array{action: 'allow'|'block'|'throttle', limit: int|null, reason: string}
     */
    public function decide(Bot $bot): array
    {
        if (! $bot->isBot()) {
            return ['action' => self::ALLOW, 'limit' => null, 'reason' => 'Not a bot.'];
        }

        if ($this->requiresVerification($bot->category) && $bot->isSpoofed()) {
            return ['action' => self::BLOCK, 'limit' => null, 'reason' => "{$bot->name} failed verification."];
        }

        [$action, $limit] = $this->policyFor((string) $bot->name, $bot->category);

        return ['action' => $action, 'limit' => $limit, 'reason' => "Policy for {$bot->name}: {$action}."];
    }

    /**
     * The policy for a bot, without verification.
     *
     * @return array{0: 'allow'|'block'|'throttle', 1: int|null}
     */
    public function policyFor(string $name, ?BotCategory $category): array
    {
        $policy = $this->bots[$name] ?? null;

        if ($policy === null) {
            foreach ($this->bots as $key => $value) {
                if (is_string($key) && strcasecmp($key, $name) === 0) {
                    $policy = $value;
                    break;
                }
            }
        }

        $policy ??= $category !== null ? ($this->policies[$category->value] ?? null) : null;
        $policy ??= $this->policies['others'] ?? null;

        return $this->parse($policy);
    }

    /**
     * The action for a category, not counting per-bot overrides.
     *
     * @return 'allow'|'block'|'throttle'
     */
    public function categoryAction(BotCategory $category): string
    {
        return $this->parse($this->policies[$category->value] ?? $this->policies['others'] ?? null)[0];
    }

    /** @return array<array-key, mixed> */
    public function botPolicies(): array
    {
        return $this->bots;
    }

    public function requiresVerification(?BotCategory $category): bool
    {
        if (is_bool($this->onlyVerified)) {
            return $this->onlyVerified;
        }

        if ($category === null) {
            return false;
        }

        // "others", as in policies, covers every category not listed: here, all of them.
        return in_array($category->value, $this->onlyVerified, true) || in_array('others', $this->onlyVerified, true);
    }

    /**
     * @return array{0: 'allow'|'block'|'throttle', 1: int|null}
     */
    private function parse(mixed $policy): array
    {
        if (! is_string($policy)) {
            return [self::ALLOW, null];
        }

        $policy = strtolower(trim($policy));

        if ($policy === self::BLOCK || $policy === 'deny') {
            return [self::BLOCK, null];
        }

        if (preg_match('/^throttle(?::(\d+))?$/', $policy, $m)) {
            return [self::THROTTLE, isset($m[1]) ? max(1, (int) $m[1]) : $this->throttle];
        }

        return [self::ALLOW, null];
    }
}
