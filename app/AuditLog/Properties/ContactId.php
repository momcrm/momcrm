<?php

declare(strict_types=1);

namespace App\AuditLog\Properties;

use App\Shared\Abstracts\AbstractUuid;

final class ContactId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'contact_id';
    }
}
