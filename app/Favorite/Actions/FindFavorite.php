<?php

declare(strict_types=1);

namespace App\Favorite\Actions;

use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Favorite\FavoritableTypeEnum;
use App\Favorite\FavoriteEloquentModel;
use App\Favorite\Properties\CreatedAt;
use App\Favorite\Properties\FavoritableId;
use App\Favorite\Properties\FavoritableType;
use App\Favorite\Properties\Id;
use App\Favorite\Properties\TeamId;
use App\Favorite\Properties\UserId;
use App\Project\Actions\FindProject;
use App\Shared\Types;
use App\Ticket\Actions\FindTicket;

final class FindFavorite
{
    /**
     * The ids of the records of one kind someone has starred in a team.
     *
     * @return array<int, string>
     */
    public static function idsForUser(string $teamId, string $userId, FavoritableTypeEnum $type): array
    {
        return FavoriteEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->where(UserId::getDatabaseTableColumnName(), $userId)
            ->where(FavoritableType::getDatabaseTableColumnName(), $type->value)
            ->pluck(FavoritableId::getDatabaseTableColumnName())
            ->map(Types::string(...))
            ->values()
            ->all();
    }

    /**
     * What someone has starred in a team, in the order they starred it, as
     * the sidebar lists it. Archived projects and tickets, and projects they
     * may no longer see, are left out.
     *
     * @return list<array{type: string, id: string, name: string, hue: ?int}>
     */
    public static function forSidebar(string $teamId, string $userId): array
    {
        $favorites = FavoriteEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->where(UserId::getDatabaseTableColumnName(), $userId)
            ->orderBy(CreatedAt::getDatabaseTableColumnName())
            ->orderBy(Id::getDatabaseTableColumnName())
            ->get();

        $idsOf = fn (FavoritableTypeEnum $type): array => $favorites
            ->filter(fn (FavoriteEloquentModel $favorite): bool => $favorite->getAttribute(FavoritableType::getDatabaseTableColumnName()) === $type->value)
            ->map(fn (FavoriteEloquentModel $favorite): string => Types::string($favorite->getAttribute(FavoritableId::getDatabaseTableColumnName())))
            ->values()
            ->all();

        $projects = FindProject::sidebarItemsByIds($teamId, $userId, $idsOf(FavoritableTypeEnum::Project));
        $tickets = FindTicket::titlesByIds($teamId, $idsOf(FavoritableTypeEnum::Ticket));
        $customers = FindCustomer::byIdsForTeam($teamId, $idsOf(FavoritableTypeEnum::Customer))
            ->mapWithKeys(fn (Customer $customer): array => [$customer->getId()->toString() => $customer->getName()->toString()])
            ->all();

        $items = [];

        foreach ($favorites as $favorite) {
            $type = Types::string($favorite->getAttribute(FavoritableType::getDatabaseTableColumnName()));
            $id = Types::string($favorite->getAttribute(FavoritableId::getDatabaseTableColumnName()));

            $item = match ($type) {
                FavoritableTypeEnum::Project->value => isset($projects[$id]) ? ['name' => $projects[$id]['name'], 'hue' => $projects[$id]['hue']] : null,
                FavoritableTypeEnum::Ticket->value => isset($tickets[$id]) ? ['name' => $tickets[$id], 'hue' => null] : null,
                FavoritableTypeEnum::Customer->value => isset($customers[$id]) ? ['name' => $customers[$id], 'hue' => null] : null,
                default => null,
            };

            if ($item !== null) {
                $items[] = ['type' => $type, 'id' => $id, ...$item];
            }
        }

        return $items;
    }
}
