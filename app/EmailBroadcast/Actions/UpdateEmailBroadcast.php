<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Saves a broadcast as it now is.
 */
final readonly class UpdateEmailBroadcast
{
    public function __construct(
        private EmailBroadcast $broadcast,
    ) {}

    public function __invoke(): EmailBroadcast
    {
        $model = EmailBroadcastEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->broadcast->getId()->toString());

        if ($model === null) {
            return $this->broadcast;
        }

        $model->update($this->broadcast->forDatabaseUpdate());

        return EmailBroadcast::fromEloquentModel($model->refresh());
    }

    public static function fromEmailBroadcast(EmailBroadcast $broadcast): EmailBroadcast
    {
        return new self($broadcast)->handle();
    }

    public function handle(): EmailBroadcast
    {
        return $this->__invoke();
    }

    public function execute(): EmailBroadcast
    {
        return $this->__invoke();
    }
}
