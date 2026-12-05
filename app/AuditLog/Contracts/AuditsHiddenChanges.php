<?php

declare(strict_types=1);

namespace App\AuditLog\Contracts;

/**
 * An Auditable model with hidden attributes whose changes are still worth a
 * row: that an article's body or a connector's credentials changed, never
 * what they held.
 */
interface AuditsHiddenChanges
{
    /**
     * @return list<string>
     */
    public function auditedWithoutValues(): array;
}
