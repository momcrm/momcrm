<?php

declare(strict_types=1);

namespace App\Customer\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The SLA policy the company's tickets are held to, when not the team's
 * default. Set from the SLA settings, so it is not part of the company's form.
 */
final class SlaPolicyId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'sla_policy_id';
    }
}
