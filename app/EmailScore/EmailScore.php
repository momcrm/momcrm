<?php

declare(strict_types=1);

namespace App\EmailScore;

use App\EmailScore\Factories\EmailScoreFactory;
use App\EmailScore\Properties\CreatedAt;
use App\EmailScore\Properties\Email;
use App\EmailScore\Properties\Id;
use App\EmailScore\Properties\Score;
use App\EmailScore\Properties\TeamId;
use App\EmailScore\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * How taken a person is with a team's marketing emails, as points: some for
 * each email they open and more for each one they follow a link in. It is
 * kept by address, like what they said about marketing emails.
 *
 * @extends AbstractData<EmailScoreEloquentModel>
 */
final class EmailScore extends AbstractData
{
    public function __construct(
        public CreatedAt $createdAt,
        public Email $email,
        public Id $id,
        public Score $score,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailScoreFactory
    {
        return EmailScoreEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailScoreCollection
    {
        if ($items instanceof EmailScoreCollection) {
            return $items;
        }

        return EmailScoreCollection::make(parent::collect($items, $method)->all());
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function setEmail(mixed $email): self
    {
        $this->email = new Email($email instanceof AbstractValue ? $email->toValue() : $email);

        return $this;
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

    public function getScore(): Score
    {
        return $this->score;
    }

    public function setScore(mixed $score): self
    {
        $this->score = new Score($score instanceof AbstractValue ? $score->toValue() : $score);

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

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }
}
