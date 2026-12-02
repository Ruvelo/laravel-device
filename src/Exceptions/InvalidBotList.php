<?php

declare(strict_types=1);

namespace Ruvelo\Device\Exceptions;

use RuntimeException;

/** A bot list (downloaded by `device:update`, or stored locally) that can't be used. */
final class InvalidBotList extends RuntimeException implements DeviceException
{
    public static function because(string $reason): self
    {
        return new self("The bot list can't be used: {$reason}");
    }
}
