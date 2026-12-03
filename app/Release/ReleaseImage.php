<?php

declare(strict_types=1);

namespace App\Release;

use App\Release\Actions\CheckForUpdates;

/**
 * The Docker image every release is published as, ghcr.io/momcrm/momcrm.
 */
final class ReleaseImage
{
    /**
     * The image, or one release of it when a version is given.
     */
    public static function name(?string $version = null): string
    {
        $name = 'ghcr.io/'.CheckForUpdates::repository();

        return $version === null ? $name : "{$name}:{$version}";
    }

    /**
     * Whether an image reference is MomCRM's, at any tag or digest.
     */
    public static function isMomcrm(string $image): bool
    {
        $name = self::name();

        return $image === $name || str_starts_with($image, "{$name}:") || str_starts_with($image, "{$name}@");
    }
}
