<?php

declare(strict_types=1);

namespace App\Deal;

use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What the deal list is showing, read from the query string: the view (the
 * table, or a board with a column per status), a search, a status, a
 * source, a company, an owner (or `none` for deals nobody owns) and custom
 * field values. Values that make no sense are ignored.
 */
final readonly class DealListFilters
{
    /** The owner filter for deals nobody owns. */
    public const string NOBODY = 'none';

    /** The record table, the view with no `view` asked for. */
    public const string VIEW_TABLE = 'table';

    /** A column per deal status, each in its board order. */
    public const string VIEW_BOARD = 'board';

    /**
     * @param  array<string, string>  $customFields  By field id.
     */
    public function __construct(
        public ?string $search = null,
        public ?string $statusId = null,
        public ?string $sourceId = null,
        public ?string $customerId = null,
        public ?string $ownerId = null,
        public array $customFields = [],
        public string $view = self::VIEW_TABLE,
    ) {}

    public static function fromRequest(Request $request, CustomFieldCollection $fields): self
    {
        $owner = $request->string('owner')->toString();

        return new self(
            search: $request->string('search')->trim()->toString() ?: null,
            statusId: self::uuid($request->string('status')->toString()),
            sourceId: self::uuid($request->string('source')->toString()),
            customerId: self::uuid($request->string('customer')->toString()),
            ownerId: $owner === self::NOBODY ? self::NOBODY : self::uuid($owner),
            customFields: CustomFieldQuery::filtersFromRequest($request, $fields),
            view: $request->query('view') === self::VIEW_BOARD ? self::VIEW_BOARD : self::VIEW_TABLE,
        );
    }

    /**
     * @return array{view: string, search: ?string, status: ?string, source: ?string, customer: ?string, owner: ?string, custom_fields: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'view' => $this->view,
            'search' => $this->search,
            'status' => $this->statusId,
            'source' => $this->sourceId,
            'customer' => $this->customerId,
            'owner' => $this->ownerId,
            'custom_fields' => $this->customFields,
        ];
    }

    /**
     * The same filters, narrowed to one company's deals.
     */
    public function forCustomer(string $customerId): self
    {
        return new self(
            search: $this->search,
            statusId: $this->statusId,
            sourceId: $this->sourceId,
            customerId: $customerId,
            ownerId: $this->ownerId,
            customFields: $this->customFields,
            view: $this->view,
        );
    }

    public function isBoard(): bool
    {
        return $this->view === self::VIEW_BOARD;
    }

    private static function uuid(string $value): ?string
    {
        return Str::isUuid($value) ? $value : null;
    }
}
