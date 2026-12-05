<?php

declare(strict_types=1);

namespace App\TimeEntry\Actions;

use App\TimeEntry\Properties\Id;
use App\TimeEntry\TimeEntry;
use App\TimeEntry\TimeEntryEloquentModel;

final readonly class CreateTimeEntry
{
    public function __construct(
        private TimeEntry $timeEntry,
    ) {}

    public function __invoke(): TimeEntry
    {
        if ($this->timeEntry->getId()->isNull()) {
            $this->timeEntry->setId(Id::generate());
        }

        $model = TimeEntryEloquentModel::query()->create($this->timeEntry->forDatabaseCreate());

        return TimeEntry::fromEloquentModel($model->refresh());
    }

    public static function fromTimeEntry(TimeEntry $timeEntry): TimeEntry
    {
        return new self($timeEntry)->handle();
    }

    public function handle(): TimeEntry
    {
        return $this->__invoke();
    }

    public function execute(): TimeEntry
    {
        return $this->__invoke();
    }
}
