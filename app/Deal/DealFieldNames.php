<?php

declare(strict_types=1);

namespace App\Deal;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;

/**
 * What a deal's fields are called on screen, so the activity feed can say
 * which ones a save changed. The status and owner have activity of their
 * own, so they are left out.
 */
final class DealFieldNames
{
    /**
     * The names of the fields a change of status sets by itself: why the
     * deal was lost, its probability and when it closed.
     */
    public const array SET_BY_STATUS = ['Lost reason', 'Lost notes', 'Probability', 'Closed'];

    /**
     * @var array<string, string>
     */
    private const array BUILT_IN = [
        'name' => 'Name',
        'customer_id' => 'Company',
        'contact_id' => 'Contact',
        'amount_in_cents' => 'Amount',
        'currency' => 'Currency',
        'probability' => 'Probability',
        'expected_close_on' => 'Expected close',
        'closed_on' => 'Closed',
        'source_id' => 'Source',
        'lost_reason_id' => 'Lost reason',
        'lost_notes' => 'Lost notes',
    ];

    /**
     * The names of the fields whose value differs between the two.
     *
     * @return list<string>
     */
    public static function changed(string $teamId, Deal $before, Deal $after): array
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
            foreach (FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Deal) as $field) {
                $id = $field->getId()->toString();

                if (($old['custom_fields'][$id] ?? null) != ($new['custom_fields'][$id] ?? null)) {
                    $changed[] = $field->getName()->toString();
                }
            }
        }

        return $changed;
    }
}
