<?php

declare(strict_types=1);

namespace App\Lead;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;

/**
 * What a lead's fields are called on screen, so the activity feed can say
 * which ones a save changed. The status and owner have activity of their
 * own, so they are left out.
 */
final class LeadFieldNames
{
    /** The names of the fields saying why a lead was lost. */
    public const array LOST = ['Lost reason', 'Lost notes'];

    /**
     * @var array<string, string>
     */
    private const array BUILT_IN = [
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'email' => 'Email',
        'mobile_phone' => 'Mobile',
        'phone' => 'Phone',
        'job_title' => 'Job title',
        'organization' => 'Organisation',
        'website' => 'Website',
        'employees' => 'Employees',
        'annual_revenue_in_cents' => 'Annual revenue',
        'industry' => 'Industry',
        'source_id' => 'Source',
        'lost_reason_id' => 'Lost reason',
        'lost_notes' => 'Lost notes',
    ];

    /**
     * The names of the fields whose value differs between the two.
     *
     * @return list<string>
     */
    public static function changed(string $teamId, Lead $before, Lead $after): array
    {
        $old = $before->toSummary();
        $new = $after->toSummary();
        $changed = [];

        foreach (self::BUILT_IN as $key => $name) {
            if ($old[$key] !== $new[$key]) {
                $changed[] = $name;
            }
        }

        if ($old['custom_fields'] != $new['custom_fields']) {
            foreach (FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead) as $field) {
                $id = $field->getId()->toString();

                if (($old['custom_fields'][$id] ?? null) != ($new['custom_fields'][$id] ?? null)) {
                    $changed[] = $field->getName()->toString();
                }
            }
        }

        return $changed;
    }
}
