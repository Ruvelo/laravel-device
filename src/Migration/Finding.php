<?php

declare(strict_types=1);

namespace Ruvelo\Device\Migration;

/**
 * A line worth a look after the migration.
 *
 * @internal
 */
final readonly class Finding
{
    /** A jenssegers/agent call whose answer changed on purpose. */
    public const BEHAVIOUR = 'behaviour';

    /** A class that came with jenssegers/agent's own dependencies. */
    public const DEPENDENCY = 'dependency';

    /** Something the migration couldn't rewrite. */
    public const MANUAL = 'manual';

    public function __construct(
        public string $path,
        public int $line,
        public string $message,
        public string $kind,
    ) {}

    public function location(): string
    {
        return $this->path.':'.$this->line;
    }
}
