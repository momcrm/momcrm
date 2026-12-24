<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

final readonly class DeleteEmailBroadcast
{
    public function __construct(
        private EmailBroadcast $broadcast,
    ) {}

    public function __invoke(): void
    {
        EmailBroadcastEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->broadcast->getId()->toString())
            ?->delete();
    }

    public static function fromEmailBroadcast(EmailBroadcast $broadcast): void
    {
        new self($broadcast)->handle();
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
