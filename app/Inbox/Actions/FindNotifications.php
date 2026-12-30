<?php

declare(strict_types=1);

namespace App\Inbox\Actions;

use App\Inbox\InboxKindEnum;
use App\Inbox\InboxLink;
use App\Inbox\InboxNotifications;
use App\Inbox\InboxTickets;
use App\Shared\Types;
use App\User\UserEloquentModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * Someone's in-app notifications in their current team.
 */
final class FindNotifications
{
    public const int LIMIT = 100;

    /** The parts of a notification's payload a search looks at. */
    private const array SEARCHED = ['title', 'actor_name', 'project_name', 'excerpt'];

    /**
     * Newest first, optionally of one kind, only unread ones, or those whose
     * title, sender, project or excerpt contains the search.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function forUser(UserEloquentModel $user, ?InboxKindEnum $kind = null, bool $unreadOnly = false, ?string $search = null): Collection
    {
        $notifications = InboxNotifications::query($user)
            ->when($kind, fn (Builder $query, InboxKindEnum $kind) => $query->where('data->kind', $kind->value))
            ->when($unreadOnly, fn (Builder $query) => $query->whereNull('read_at'))
            ->when($search, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                foreach (self::SEARCHED as $key) {
                    $query->orWhere("data->{$key}", 'ilike', "%{$search}%");
                }
            }))
            ->latest()
            ->limit(self::LIMIT)
            ->get();
        $tickets = InboxTickets::for($user, $notifications);

        return $notifications
            ->toBase()
            ->map(fn (DatabaseNotification $notification): array => self::listItem($notification, $tickets))
            ->values();
    }

    /**
     * Unread notifications per kind, plus the total.
     *
     * @return array<string, int>
     */
    public static function unreadCounts(UserEloquentModel $user): array
    {
        $counts = InboxNotifications::query($user)
            ->whereNull('read_at')
            ->get(['data'])
            ->countBy(fn (DatabaseNotification $notification): string => Types::string($notification->data['kind'] ?? ''));

        return [
            'all' => Types::intOrZero($counts->sum()),
            ...collect(InboxKindEnum::cases())->mapWithKeys(fn (InboxKindEnum $kind): array => [$kind->value => (int) $counts->get($kind->value, 0)])->all(),
        ];
    }

    public static function countUnread(UserEloquentModel $user): int
    {
        return InboxNotifications::query($user)->whereNull('read_at')->count();
    }

    public static function existsForUser(UserEloquentModel $user, string $id): bool
    {
        return InboxNotifications::query($user)->whereKey($id)->exists();
    }

    /**
     * @param  array<string, array{customer_name: ?string, assignee_name: ?string, has_files: bool}>  $tickets  By ticket id.
     * @return array<string, mixed>
     */
    private static function listItem(DatabaseNotification $notification, array $tickets): array
    {
        /** @var array<string, mixed> $data */
        $data = $notification->data;

        return [
            ...$data,
            'id' => $notification->id,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
            'url' => InboxLink::for($data),
            'ticket' => $tickets[InboxTickets::idFrom($notification)] ?? null,
        ];
    }
}
