<?php

declare(strict_types=1);

namespace App\Contact;

use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use App\EmailPreference\EmailPreferenceQuery;
use App\EmailScore\EmailScoreQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What the contact list is narrowed by, read from the query string: a
 * search, a portal role, whether they are their company's primary contact,
 * whether they may sign in to the portal, what they said about marketing
 * emails, custom field values, and the company they belong to. Values that
 * make no sense are ignored.
 */
final readonly class ContactListFilters
{
    /**
     * @param  array<string, string>  $customFields  By field id.
     */
    public function __construct(
        public ?string $search,
        public ?string $roleId,
        public ?bool $isPrimary,
        public ?bool $hasPortalAccess,
        public array $customFields,
        public ?string $customerId = null,
        public ?string $marketing = null,
        public ?string $score = null,
    ) {}

    public static function fromRequest(Request $request, CustomFieldCollection $fields): self
    {
        return new self(
            search: $request->string('search')->trim()->toString() ?: null,
            roleId: Str::isUuid($request->string('role')->toString()) ? $request->string('role')->toString() : null,
            isPrimary: self::yesOrNo($request->string('primary')->toString()),
            hasPortalAccess: self::yesOrNo($request->string('portal')->toString()),
            customFields: CustomFieldQuery::filtersFromRequest($request, $fields),
            customerId: Str::isUuid($request->string('customer')->toString()) ? $request->string('customer')->toString() : null,
            marketing: EmailPreferenceQuery::accepts($request->query(EmailPreferenceQuery::FILTER)),
            score: EmailScoreQuery::accepts($request->query(EmailScoreQuery::FILTER)),
        );
    }

    /**
     * The same filters, narrowed to one company's contacts.
     */
    public function forCustomer(string $customerId): self
    {
        return new self($this->search, $this->roleId, $this->isPrimary, $this->hasPortalAccess, $this->customFields, $customerId, $this->marketing, $this->score);
    }

    /**
     * @return array{search: ?string, role: ?string, primary: ?string, portal: ?string, marketing: ?string, score: ?string, custom_fields: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'role' => $this->roleId,
            'primary' => $this->isPrimary === null ? null : ($this->isPrimary ? '1' : '0'),
            'portal' => $this->hasPortalAccess === null ? null : ($this->hasPortalAccess ? '1' : '0'),
            'marketing' => $this->marketing,
            'score' => $this->score,
            'custom_fields' => $this->customFields,
        ];
    }

    /**
     * The filters as the list takes them from a query string, for saving as
     * a segment. Filters not in use are left out, and so is the company: a
     * segment is saved from the Contacts page, not from one company's tab.
     *
     * @return array<string, string|array<string, string>>
     */
    public function toQuery(): array
    {
        $filters = $this->toArray();

        return array_filter([
            'search' => $filters['search'],
            'role' => $filters['role'],
            'primary' => $filters['primary'],
            'portal' => $filters['portal'],
            EmailPreferenceQuery::FILTER => $filters['marketing'],
            EmailScoreQuery::FILTER => $filters['score'],
            CustomFieldQuery::FILTERS => $this->customFields === [] ? null : $this->customFields,
        ], fn (string|array|null $value): bool => $value !== null);
    }

    private static function yesOrNo(string $value): ?bool
    {
        return match ($value) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
