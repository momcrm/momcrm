<?php

declare(strict_types=1);

namespace App\CustomField;

use App\CustomField\Actions\FindCustomField;

/**
 * The two ends of the team's record links, as each object sees them. A link
 * is stored once, as a field on the object whose records hold the linked
 * record ("Vehicle" on a ticket). Its other end is a field in name only, on
 * the object linked to ("Tickets" on a vehicle).
 */
final class CustomFieldLinkEnds
{
    /** The end that is the stored field. */
    public const string OWN = 'own';

    /** The end on the object linked to. */
    public const string OTHER = 'other';

    /**
     * The names in use on an object, in lower case: its custom fields,
     * archived or not, and the named other ends of links that point at it.
     * Ends in `$except` are left out, so a field can keep its own names.
     *
     * @param  string  $objectKey  A built-in kind ("ticket") or a custom object's id.
     * @param  list<array{0: string, 1: self::OWN|self::OTHER}>  $except  Field ids, each with the end to leave out.
     * @return list<string>
     */
    public static function namesOn(string $teamId, string $objectKey, array $except = []): array
    {
        $names = [];

        foreach (FindCustomField::allForTeam($teamId) as $field) {
            $id = $field->getId()->toString();

            if ($field->objectKey() === $objectKey && ! in_array([$id, self::OWN], $except, true)) {
                $names[] = self::normalize($field->getName()->toString());
            }

            if ($field->linkedObjectKey() === $objectKey && $field->getInverseName()->isNotNull() && ! in_array([$id, self::OTHER], $except, true)) {
                $names[] = self::normalize($field->getInverseName()->toString());
            }
        }

        return $names;
    }

    /**
     * The team's links that point at an object, archived or not, in the
     * order of the objects they are on.
     *
     * @param  string  $objectKey  A built-in kind ("ticket") or a custom object's id.
     * @return list<CustomField>
     */
    public static function pointingAt(string $teamId, string $objectKey): array
    {
        return array_values(FindCustomField::allForTeam($teamId)
            ->filter(fn (CustomField $field): bool => $field->linkedObjectKey() === $objectKey)
            ->all());
    }

    /**
     * A name as names are compared: trimmed, in lower case.
     */
    public static function normalize(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
