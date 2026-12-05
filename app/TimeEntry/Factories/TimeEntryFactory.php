<?php

declare(strict_types=1);

namespace App\TimeEntry\Factories;

use App\Shared\Types;
use App\Ticket\TicketEloquentModel;
use App\TimeEntry\Properties\Billable;
use App\TimeEntry\Properties\ChargeId;
use App\TimeEntry\Properties\Minutes;
use App\TimeEntry\Properties\TeamId;
use App\TimeEntry\Properties\TicketId;
use App\TimeEntry\Properties\UserId;
use App\TimeEntry\Properties\WorkedOn;
use App\TimeEntry\TimeEntryEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntryEloquentModel>
 */
final class TimeEntryFactory extends Factory
{
    protected $model = TimeEntryEloquentModel::class;

    /**
     * Time that isn't billed. Use forTicket() to keep its team and ticket
     * together.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TicketId::getDatabaseTableColumnName() => TicketEloquentModel::factory(),
            TeamId::getDatabaseTableColumnName() => fn (array $attributes): string => Types::string(TicketEloquentModel::query()->withoutGlobalScopes()->whereKey($attributes[TicketId::getDatabaseTableColumnName()])->value('team_id')),
            UserId::getDatabaseTableColumnName() => UserEloquentModel::factory(),
            WorkedOn::getDatabaseTableColumnName() => now()->toDateString(),
            Minutes::getDatabaseTableColumnName() => fake()->randomElement([15, 30, 45, 60, 90]),
            Billable::getDatabaseTableColumnName() => false,
            ChargeId::getDatabaseTableColumnName() => null,
        ];
    }

    public function forTicket(TicketEloquentModel $ticket): self
    {
        return $this->state([
            TeamId::getDatabaseTableColumnName() => $ticket->team_id,
            TicketId::getDatabaseTableColumnName() => $ticket->id,
        ]);
    }
}
