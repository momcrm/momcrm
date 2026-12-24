<?php

declare(strict_types=1);

namespace App\Segment\Actions;

use App\Segment\Segment;
use App\Segment\SegmentEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

final readonly class DeleteSegment
{
    public function __construct(
        private Segment $segment,
    ) {}

    public function __invoke(): void
    {
        SegmentEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->segment->getId()->toString())
            ?->delete();
    }

    public static function fromSegment(Segment $segment): void
    {
        new self($segment)->handle();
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
