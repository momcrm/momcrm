<?php

declare(strict_types=1);

namespace App\AuditLog\Properties;

use App\Contact\Contact as ContactData;
use App\Shared\Abstracts\AbstractRelatedData;

/**
 * The customer's contact who acted in the portal, when loaded.
 *
 * @extends AbstractRelatedData<ContactData>
 */
final class Contact extends AbstractRelatedData
{
    public static function getName(): string
    {
        return 'contact';
    }

    public static function dataClass(): string
    {
        return ContactData::class;
    }
}
