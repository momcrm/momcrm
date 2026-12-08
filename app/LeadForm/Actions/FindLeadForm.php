<?php

declare(strict_types=1);

namespace App\LeadForm\Actions;

use App\LeadForm\LeadForm;
use App\LeadForm\LeadFormEloquentModel;
use App\LeadForm\Properties\TeamId;
use App\LeadForm\Properties\Token;

final class FindLeadForm
{
    /**
     * The team's form; empty until the team first saves it.
     */
    public static function forTeam(string $teamId): LeadForm
    {
        $model = LeadFormEloquentModel::query()->where(TeamId::getDatabaseTableColumnName(), $teamId)->first();

        return $model === null ? LeadForm::new() : LeadForm::fromEloquentModel($model);
    }

    /**
     * The form with this public address; empty if there is none.
     */
    public static function byToken(string $token): LeadForm
    {
        $model = LeadFormEloquentModel::query()->where(Token::getDatabaseTableColumnName(), $token)->first();

        return $model === null ? LeadForm::new() : LeadForm::fromEloquentModel($model);
    }
}
