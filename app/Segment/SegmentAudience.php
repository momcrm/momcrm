<?php

declare(strict_types=1);

namespace App\Segment;

use App\Contact\Actions\FindContact;
use App\Contact\ContactListFilters;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\Lead\Actions\FindLead;
use App\Lead\LeadListFilters;
use App\Segment\Actions\FindSegment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Who a segment is of. A segment keeps its list's filters as that list
 * takes them from a query string, so the list itself decides who matches:
 * opening a segment is opening its list with those filters.
 */
final class SegmentAudience
{
    /**
     * The query string key a list is told under which segment it is showing.
     */
    public const string OPENED = 'segment';

    /**
     * The filters a list would act on out of what was sent, as kept in a
     * segment. Anything the list would ignore is dropped.
     *
     * @param  array<array-key, mixed>  $query
     * @return array<string, string|array<string, string>>
     */
    public static function filters(string $teamId, SegmentTargetEnum $target, array $query): array
    {
        $request = Request::create('/', 'GET', $query);

        return match ($target) {
            SegmentTargetEnum::Lead => self::leadFilters($teamId, $request)->toQuery(),
            SegmentTargetEnum::Contact => self::contactFilters($teamId, $request)->toQuery(),
        };
    }

    /**
     * How many records the segment matches now, and at how many different
     * addresses they can be sent marketing emails: records with no address
     * or whose owner unsubscribed are left out, and a shared address counts
     * once.
     *
     * @return array{people: int, emailable: int}
     */
    public static function counts(Segment $segment): array
    {
        $teamId = $segment->getTeamId()->toString();
        $request = Request::create('/', 'GET', $segment->getFilters()->toQuery());

        if ($segment->getTarget()->toEnum() === SegmentTargetEnum::Contact) {
            $filters = self::contactFilters($teamId, $request);

            return [
                'people' => FindContact::countForTeam($teamId, $filters),
                'emailable' => FindContact::countEmailableForTeam($teamId, $filters),
            ];
        }

        $filters = self::leadFilters($teamId, $request);

        return [
            'people' => FindLead::countForTeam($teamId, $filters),
            'emailable' => FindLead::countEmailableForTeam($teamId, $filters),
        ];
    }

    /**
     * Hands over, a batch at a time, the segment's people who can be sent
     * marketing emails now: those with an address whose owner has not
     * unsubscribed. An address shared by several of them comes once for
     * each, so whoever sends to them sends to an address once.
     *
     * @param  callable(list<array{id: string, email: string, first_name: ?string, last_name: ?string, company: ?string}>): void  $each
     */
    public static function eachEmailable(Segment $segment, callable $each): void
    {
        $teamId = $segment->getTeamId()->toString();
        $request = Request::create('/', 'GET', $segment->getFilters()->toQuery());

        match ($segment->getTarget()->toEnum()) {
            SegmentTargetEnum::Lead => FindLead::eachEmailableForTeam($teamId, self::leadFilters($teamId, $request), $each),
            SegmentTargetEnum::Contact => FindContact::eachEmailableForTeam($teamId, self::contactFilters($teamId, $request), $each),
        };
    }

    /**
     * The address of the segment's list with its filters on, which tells
     * the list which segment it is showing.
     */
    public static function url(Segment $segment): string
    {
        return route($segment->getTarget()->toEnum()->listRoute(), [
            ...$segment->getFilters()->toQuery(),
            self::OPENED => $segment->getId()->toString(),
        ]);
    }

    /**
     * The segment a list was opened from, when the request names one of the
     * team's for that list; null otherwise. `changed` says the list's
     * filters are no longer the ones the segment was saved with.
     *
     * @return array{id: string, name: string, changed: bool}|null
     */
    public static function opened(Request $request, string $teamId, SegmentTargetEnum $target): ?array
    {
        $id = $request->string(self::OPENED)->toString();
        $segment = FindSegment::byIdForTeam(Str::isUuid($id) ? $id : null, $teamId);

        if ($segment->isNull() || $segment->getTarget()->toEnum() !== $target) {
            return null;
        }

        return [
            'id' => $segment->getId()->toString(),
            'name' => $segment->getName()->toString(),
            'changed' => self::filters($teamId, $target, $request->query()) != $segment->getFilters()->toQuery(),
        ];
    }

    private static function leadFilters(string $teamId, Request $request): LeadListFilters
    {
        return LeadListFilters::fromRequest($request, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead));
    }

    private static function contactFilters(string $teamId, Request $request): ContactListFilters
    {
        return ContactListFilters::fromRequest($request, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact));
    }
}
