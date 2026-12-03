<?php

declare(strict_types=1);

namespace App\Attachment\Exceptions;

use RuntimeException;

final class CouldNotStoreAttachment extends RuntimeException
{
    /**
     * The files disk refused the write. Its disks don't throw by themselves,
     * so without this the attachment would be saved pointing at no file.
     */
    public static function writeFailed(string $name): self
    {
        return new self("Couldn't store the file {$name}.");
    }
}
