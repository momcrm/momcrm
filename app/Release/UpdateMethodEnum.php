<?php

declare(strict_types=1);

namespace App\Release;

use App\Shared\Traits\Enum;

/**
 * How MomCRM updates itself in one click. Railway and Coolify are reached
 * with a token a platform admin gives once, kept as an UpdateConnection; a
 * git checkout runs the update in its own folder and needs none.
 */
enum UpdateMethodEnum: string
{
    use Enum;

    case Railway = 'railway';
    case Coolify = 'coolify';
    case Git = 'git';

    public function needsConnection(): bool
    {
        return $this !== self::Git;
    }

    public function label(): string
    {
        return match ($this) {
            self::Railway => 'Railway',
            self::Coolify => 'Coolify',
            self::Git => 'git',
        };
    }
}
