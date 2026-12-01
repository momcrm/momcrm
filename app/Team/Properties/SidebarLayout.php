<?php

declare(strict_types=1);

namespace App\Team\Properties;

use App\Team\TeamSidebar;
use Mom\Data\AbstractCollection;

/**
 * The order of the team's sidebar as the team saved it; empty until it
 * changes the default.
 *
 * @phpstan-import-type Sidebar from TeamSidebar
 */
final class SidebarLayout extends AbstractCollection
{
    public static bool $includeInDatabaseCreate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'sidebar_layout';
    }

    /**
     * The sidebar to show: what the team saved, with anything missing put
     * back where the default has it.
     *
     * @return Sidebar
     */
    public function toSidebar(): array
    {
        return TeamSidebar::resolve($this->toNullableArray());
    }
}
