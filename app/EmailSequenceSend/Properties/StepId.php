<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The step that was sent.
 */
final class StepId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email_sequence_step_id';
    }
}
