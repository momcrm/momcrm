<?php

declare(strict_types=1);

namespace App\LeadForm\Actions;

use App\LeadForm\LeadForm;
use App\LeadForm\LeadFormEloquentModel;
use App\LeadForm\Properties\Id;
use App\LeadForm\Properties\Token;

/**
 * Saves a team's form, giving it its address the first time.
 */
final readonly class SaveLeadForm
{
    public function __construct(
        private LeadForm $form,
    ) {}

    public function __invoke(): LeadForm
    {
        $model = LeadFormEloquentModel::query()->find($this->form->getId()->toNullableString());

        if ($model === null) {
            $this->form->setId(Id::generate())->setToken(Token::generate());
            $model = LeadFormEloquentModel::query()->create($this->form->forDatabaseCreate());
        } else {
            $model->update($this->form->forDatabaseUpdate());
        }

        return LeadForm::fromEloquentModel($model->refresh());
    }

    public static function fromLeadForm(LeadForm $form): LeadForm
    {
        return new self($form)->handle();
    }

    public function handle(): LeadForm
    {
        return $this->__invoke();
    }

    public function execute(): LeadForm
    {
        return $this->__invoke();
    }
}
