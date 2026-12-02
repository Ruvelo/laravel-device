<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Illuminate\Http\Request;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Detector;

/**
 * The bot behind a request, if any, and whether it is who it says it is.
 *
 *     Device::bot()->isVerified();     // true, false, or null when it can't be told
 *     $request->bot()->verification(); // the details
 *
 * Verification is computed on first use and remembered on this object.
 */
final class Bot
{
    private ?Verification $verification = null;

    public function __construct(
        public readonly ?string $name,
        public readonly ?BotCategory $category,
        public readonly ?string $ip,
        private readonly ?BotVerifier $verifier = null,
    ) {}

    /** The bot behind a request: the current one when none is given. */
    public static function fromRequest(?Request $request = null): self
    {
        $request ??= app('request');
        $device = app(Detector::class)->fromRequest($request);

        return new self(
            $device->isBot ? $device->botName : null,
            $device->isBot ? $device->botCategory : null,
            $request->ip(),
            app(BotVerifier::class),
        );
    }

    /** Whether the request claims to be a bot at all. */
    public function isBot(): bool
    {
        return $this->name !== null;
    }

    /** True for bots in any of the three AI categories. */
    public function isAi(): bool
    {
        return $this->category?->isAi() ?? false;
    }

    /**
     * True when the operator's published IP ranges (or DNS, when enabled)
     * confirm the claim, false when they contradict it, and null when the
     * operator publishes no method, the ranges aren't synced, or the request
     * isn't a bot.
     */
    public function isVerified(): ?bool
    {
        return $this->verification()->isVerified();
    }

    /** A bot that claims to be a known operator's and fails its check. */
    public function isSpoofed(): bool
    {
        return $this->verification()->status === VerificationStatus::Spoofed;
    }

    public function verification(): Verification
    {
        return $this->verification ??= ($this->verifier ?? app(BotVerifier::class))->verify($this->name, $this->ip);
    }
}
