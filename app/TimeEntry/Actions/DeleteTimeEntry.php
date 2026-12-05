<?php

declare(strict_types=1);

namespace App\TimeEntry\Actions;

use App\Charge\Actions\DeleteCharge;
use App\Charge\Actions\FindCharge;
use App\TimeEntry\TimeEntry;
use App\TimeEntry\TimeEntryEloquentModel;
use Illuminate\Support\Facades\DB;

/**
 * Deletes time from a ticket, with the charge that bills it. Time already on
 * an invoice must not be deleted: check that first.
 */
final readonly class DeleteTimeEntry
{
    public function __construct(
        private TimeEntry $timeEntry,
    ) {}

    public function __invoke(): void
    {
        DB::transaction(function (): void {
            $charge = FindCharge::byIdForTeam($this->timeEntry->getChargeId()->toNullableString(), $this->timeEntry->getTeamId()->toString());

            TimeEntryEloquentModel::query()
                ->withoutGlobalScopes()
                ->find($this->timeEntry->getId()->toString())
                ?->delete();

            if ($charge->isNotNull()) {
                DeleteCharge::fromCharge($charge);
            }
        });
    }

    public static function fromTimeEntry(TimeEntry $timeEntry): void
    {
        new self($timeEntry)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
