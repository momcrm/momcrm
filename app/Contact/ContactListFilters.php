<?php

declare(strict_types=1);

namespace App\Contact;

use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What the contact list is narrowed by, read from the query string: a
 * search, a portal role, whether they are their company's primary contact,
 * whether they may sign in to the portal, custom field values, and the
 * company they belong to. Values that make no sense are ignored.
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
        );
    }

    /**
     * The same filters, narrowed to one company's contacts.
     */
    public function forCustomer(string $customerId): self
    {
        return new self($this->search, $this->roleId, $this->isPrimary, $this->hasPortalAccess, $this->customFields, $customerId);
    }

    /**
     * @return array{search: ?string, role: ?string, primary: ?string, portal: ?string, custom_fields: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'role' => $this->roleId,
            'primary' => $this->isPrimary === null ? null : ($this->isPrimary ? '1' : '0'),
            'portal' => $this->hasPortalAccess === null ? null : ($this->hasPortalAccess ? '1' : '0'),
            'custom_fields' => $this->customFields,
        ];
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
