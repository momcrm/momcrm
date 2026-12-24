<?php

declare(strict_types=1);

namespace App\Segment\Actions;

use App\Segment\Segment;
use App\Segment\SegmentEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Saves a segment's name and filters.
 */
final readonly class UpdateSegment
{
    public function __construct(
        private Segment $segment,
    ) {}

    public function __invoke(): Segment
    {
        $model = SegmentEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->segment->getId()->toString());

        if ($model === null) {
            return $this->segment;
        }

        $model->update($this->segment->forDatabaseUpdate());

        return Segment::fromEloquentModel($model->refresh());
    }

    public static function fromSegment(Segment $segment): Segment
    {
        return new self($segment)->handle();
    }

    public function handle(): Segment
    {
        return $this->__invoke();
    }

    public function execute(): Segment
    {
        return $this->__invoke();
    }
}
