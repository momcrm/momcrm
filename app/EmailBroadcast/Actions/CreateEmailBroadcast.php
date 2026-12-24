<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Properties\Id;

final readonly class CreateEmailBroadcast
{
    public function __construct(
        private EmailBroadcast $broadcast,
    ) {}

    public function __invoke(): EmailBroadcast
    {
        if ($this->broadcast->getId()->isNull()) {
            $this->broadcast->setId(Id::generate());
        }

        $model = EmailBroadcastEloquentModel::query()->create($this->broadcast->forDatabaseCreate());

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
