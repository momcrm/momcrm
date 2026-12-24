<?php

declare(strict_types=1);

namespace App\Segment\Actions;

use App\Segment\Properties\Id;
use App\Segment\Segment;
use App\Segment\SegmentEloquentModel;

final readonly class CreateSegment
{
    public function __construct(
        private Segment $segment,
    ) {}

    public function __invoke(): Segment
    {
        if ($this->segment->getId()->isNull()) {
            $this->segment->setId(Id::generate());
        }

        $model = SegmentEloquentModel::query()->create($this->segment->forDatabaseCreate());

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
