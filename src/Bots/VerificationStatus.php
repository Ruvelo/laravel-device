<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

/**
 * The outcome of checking a bot's claimed identity.
 */
enum VerificationStatus: string
{
    /** The IP is in the operator's published ranges, or its DNS checks out. */
    case Verified = 'verified';

    /** The operator publishes a method and the request fails it: an impostor. */
    case Spoofed = 'spoofed';

    /** The operator publishes no way to verify this bot. */
    case Unverifiable = 'unverifiable';

    /**
     * A method exists but couldn't be applied: the ranges haven't been synced
     * (php artisan device:sync-bot-ranges), DNS checks are off for a DNS-only
     * operator, or the request has no IP.
     */
    case Unknown = 'unknown';

    /** The request doesn't claim to be a bot. */
    case NotABot = 'not-a-bot';

    /** True, false, or null when nothing could be concluded. */
    public function toBool(): ?bool
    {
        return match ($this) {
            self::Verified => true,
            self::Spoofed => false,
            default => null,
        };
    }
}
