<?php

declare(strict_types=1);

namespace App\LeadForm;

use App\LeadForm\Actions\FindLeadForm;
use App\LeadForm\Exceptions\CouldNotFindLeadForm;
use App\Team\Actions\FindTeam;
use App\Team\Team;

/**
 * The public side of a lead form: found by its address, and only while it
 * is turned on and its team is not suspended.
 */
final class LeadFormPage
{
    /**
     * @throws CouldNotFindLeadForm
     */
    public static function form(string $token): LeadForm
    {
        $form = FindLeadForm::byToken($token);

        if (! $form->isTakingLeads() || self::team($form)->isSuspended()) {
            throw CouldNotFindLeadForm::notFound();
        }

        return $form;
    }

    public static function team(LeadForm $form): Team
    {
        return FindTeam::byId($form->getTeamId()->toNullableString());
    }

    /**
     * What the public page needs to show the form.
     *
     * @return array{teamName: string, fields: list<array{name: string, label: string, required: bool}>}
     */
    public static function props(LeadForm $form): array
    {
        $fields = [];

        foreach ($form->getFields()->toShown() as $name => $isRequired) {
            $fields[] = ['name' => $name, 'label' => LeadFormFieldEnum::from($name)->label(), 'required' => $isRequired];
        }

        return [
            'teamName' => self::team($form)->getName()->toString(),
            'fields' => $fields,
        ];
    }
}
