<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Details of one bot verification: what was checked, against what, and why
 * it came out as it did.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class Verification implements Arrayable, JsonSerializable
{
    /**
     * @param  string|null  $method  What settled it: "ip-range" or "dns"
     * @param  string|null  $matched  The range the IP is in, or the hostname it resolves to
     * @param  list<string>  $sources  URLs of the operator's published lists and documentation
     */
    public function __construct(
        public VerificationStatus $status,
        public ?string $bot = null,
        public ?string $operator = null,
        public ?string $ip = null,
        public ?string $method = null,
        public ?string $matched = null,
        public array $sources = [],
        public ?string $reason = null,
    ) {}

    public function isVerified(): ?bool
    {
        return $this->status->toBool();
    }

    /**
     * @return array{status: string, verified: bool|null, bot: string|null, operator: string|null, ip: string|null, method: string|null, matched: string|null, sources: list<string>, reason: string|null}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'verified' => $this->isVerified(),
            'bot' => $this->bot,
            'operator' => $this->operator,
            'ip' => $this->ip,
            'method' => $this->method,
            'matched' => $this->matched,
            'sources' => $this->sources,
            'reason' => $this->reason,
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
