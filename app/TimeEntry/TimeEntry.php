<?php

declare(strict_types=1);

namespace App\TimeEntry;

use App\TimeEntry\Factories\TimeEntryFactory;
use App\TimeEntry\Properties\Billable;
use App\TimeEntry\Properties\ChargeId;
use App\TimeEntry\Properties\CreatedAt;
use App\TimeEntry\Properties\Id;
use App\TimeEntry\Properties\Minutes;
use App\TimeEntry\Properties\Note;
use App\TimeEntry\Properties\TeamId;
use App\TimeEntry\Properties\TicketId;
use App\TimeEntry\Properties\UpdatedAt;
use App\TimeEntry\Properties\UserId;
use App\TimeEntry\Properties\WorkedOn;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * Time someone spent on a ticket. Billable time on a ticket with a company is
 * billed through a one-off charge to that company (ChargeId), made when the
 * time is logged, so it waits for their next invoice like any other charge
 * and is never billed twice.
 *
 * @extends AbstractData<TimeEntryEloquentModel>
 */
final class TimeEntry extends AbstractData
{
    public function __construct(
        public Billable $billable,
        public ChargeId $chargeId,
        public CreatedAt $createdAt,
        public Id $id,
        public Minutes $minutes,
        public Note $note,
        public TeamId $teamId,
        public TicketId $ticketId,
        public UpdatedAt $updatedAt,
        public UserId $userId,
        public WorkedOn $workedOn,
    ) {}

    public static function getFactory(): TimeEntryFactory
    {
        return TimeEntryEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): TimeEntryCollection
    {
        if ($items instanceof TimeEntryCollection) {
            return $items;
        }

        return TimeEntryCollection::make(parent::collect($items, $method)->all());
    }

    public function getBillable(): Billable
    {
        return $this->billable;
    }

    public function setBillable(mixed $billable): self
    {
        $this->billable = new Billable($billable instanceof AbstractValue ? $billable->toValue() : $billable);

        return $this;
    }

    public function getChargeId(): ChargeId
    {
        return $this->chargeId;
    }

    public function setChargeId(mixed $chargeId): self
    {
        $this->chargeId = new ChargeId($chargeId instanceof AbstractValue ? $chargeId->toValue() : $chargeId);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getId(): Id
    {
        return $this->id;
    }

    public function setId(mixed $id): self
    {
        $this->id = new Id($id instanceof AbstractValue ? $id->toValue() : $id);

        return $this;
    }

    public function getMinutes(): Minutes
    {
        return $this->minutes;
    }

    public function setMinutes(mixed $minutes): self
    {
        $this->minutes = new Minutes($minutes instanceof AbstractValue ? $minutes->toValue() : $minutes);

        return $this;
    }

    public function getNote(): Note
    {
        return $this->note;
    }

    public function setNote(mixed $note): self
    {
        $this->note = new Note($note instanceof AbstractValue ? $note->toValue() : $note);

        return $this;
    }

    public function getTeamId(): TeamId
    {
        return $this->teamId;
    }

    public function setTeamId(mixed $teamId): self
    {
        $this->teamId = new TeamId($teamId instanceof AbstractValue ? $teamId->toValue() : $teamId);

        return $this;
    }

    public function getTicketId(): TicketId
    {
        return $this->ticketId;
    }

    public function setTicketId(mixed $ticketId): self
    {
        $this->ticketId = new TicketId($ticketId instanceof AbstractValue ? $ticketId->toValue() : $ticketId);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }

    public function getUserId(): UserId
    {
        return $this->userId;
    }

    public function setUserId(mixed $userId): self
    {
        $this->userId = new UserId($userId instanceof AbstractValue ? $userId->toValue() : $userId);

        return $this;
    }

    public function getWorkedOn(): WorkedOn
    {
        return $this->workedOn;
    }

    public function setWorkedOn(mixed $workedOn): self
    {
        $this->workedOn = new WorkedOn($workedOn instanceof AbstractValue ? $workedOn->toValue() : $workedOn);

        return $this;
    }
}
