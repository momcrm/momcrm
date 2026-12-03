<?php

declare(strict_types=1);

namespace App\Release\Exceptions;

use RuntimeException;

/**
 * MomCRM couldn't update itself, or couldn't reach its host with the token it
 * was given. The message is written for the platform admin, and the field
 * names what to look at when the problem is something they typed.
 */
final class CouldNotUpdate extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }

    public static function because(string $reason, ?string $field = null): self
    {
        return new self($reason, $field);
    }
}
