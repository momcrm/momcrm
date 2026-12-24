<?php

declare(strict_types=1);

namespace App\EmailPreference\Actions;

use App\EmailPreference\EmailPreference;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\Properties\Email;
use App\EmailPreference\Properties\Id;
use App\EmailPreference\Properties\TeamId;
use App\EmailPreference\Properties\Token;
use App\Shared\Types;
use Illuminate\Support\Arr;

/**
 * Saves what a team knows about emailing an address, giving it its link the
 * first time. An address has one preference per team: when one was made for
 * it meanwhile, that one is changed instead.
 */
final readonly class SaveEmailPreference
{
    public function __construct(
        private EmailPreference $preference,
    ) {}

    public function __invoke(): EmailPreference
    {
        $model = EmailPreferenceEloquentModel::query()->find($this->preference->getId()->toNullableString());

        if ($model === null) {
            $this->preference->setId(Id::generate())->setToken(Token::generate());

            $key = [TeamId::getDatabaseTableColumnName(), Email::getDatabaseTableColumnName()];
            $values = $this->preference->forDatabaseCreate();
            $model = EmailPreferenceEloquentModel::query()->createOrFirst(Types::stringKeyed(Arr::only($values, $key)), Types::stringKeyed(Arr::except($values, $key)));

            if (! $model->wasRecentlyCreated) {
                $model->update($this->preference->forDatabaseUpdate());
            }
        } else {
            $model->update($this->preference->forDatabaseUpdate());
        }

        return EmailPreference::fromEloquentModel($model->refresh());
    }

    public static function fromEmailPreference(EmailPreference $preference): EmailPreference
    {
        return new self($preference)->handle();
    }

    public function handle(): EmailPreference
    {
        return $this->__invoke();
    }

    public function execute(): EmailPreference
    {
        return $this->__invoke();
    }
}
