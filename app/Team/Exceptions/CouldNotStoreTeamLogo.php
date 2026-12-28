<?php

declare(strict_types=1);

namespace App\Team\Exceptions;

use RuntimeException;

final class CouldNotStoreTeamLogo extends RuntimeException
{
    /**
     * The files disk refused the write. Its disks don't throw by themselves,
     * so without this the team would point at a logo that is not there.
     */
    public static function writeFailed(): self
    {
        return new self("Couldn't store the team's logo.");
    }
}
