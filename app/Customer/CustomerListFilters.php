<?php

declare(strict_types=1);

namespace App\Customer;

use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What the customer list is narrowed by, read from the query string: a
 * search, a type, a billing type, a status and custom field values. Values
 * that make no sense are ignored.
 */
final readonly class CustomerListFilters
{
    /**
     * @param  array<string, string>  $customFields  By field id.
     */
    public function __construct(
        public ?string $search,
        public ?string $typeId,
        public ?CustomerBillingTypeEnum $billingType,
        public ?CustomerStatusEnum $status,
        public array $customFields,
    ) {}

    public static function fromRequest(Request $request, CustomFieldCollection $fields): self
    {
        return new self(
            search: $request->string('search')->trim()->toString() ?: null,
            typeId: Str::isUuid($request->string('type')->toString()) ? $request->string('type')->toString() : null,
            billingType: CustomerBillingTypeEnum::tryFrom($request->string('billing')->toString()),
            status: CustomerStatusEnum::tryFrom($request->string('status')->toString()),
            customFields: CustomFieldQuery::filtersFromRequest($request, $fields),
        );
    }

    /**
     * @return array{search: ?string, type: ?string, billing: ?string, status: ?string, custom_fields: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'type' => $this->typeId,
            'billing' => $this->billingType?->value,
            'status' => $this->status?->value,
            'custom_fields' => $this->customFields,
        ];
    }
}
