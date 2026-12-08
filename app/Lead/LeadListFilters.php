<?php

declare(strict_types=1);

namespace App\Lead;

use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What the lead list is showing, read from the query string: the view (the
 * table, or a board with a column per status), a search, a status, a
 * source, an owner (or `none` for leads nobody owns), whether converted
 * leads are shown and custom field values. Converted leads are left out
 * unless asked for. Values that make no sense are ignored.
 */
final readonly class LeadListFilters
{
    /** The owner filter for leads nobody owns. */
    public const string NOBODY = 'none';

    /** The converted filter for converted leads only. */
    public const string CONVERTED_ONLY = 'only';

    /** The converted filter for converted leads as well as the others. */
    public const string CONVERTED_TOO = 'all';

    /** The record table, the view with no `view` asked for. */
    public const string VIEW_TABLE = 'table';

    /** A column per lead status, each in its board order. */
    public const string VIEW_BOARD = 'board';

    /**
     * @param  array<string, string>  $customFields  By field id.
     */
    public function __construct(
        public ?string $search = null,
        public ?string $statusId = null,
        public ?string $sourceId = null,
        public ?string $ownerId = null,
        public ?string $converted = null,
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
            ownerId: $owner === self::NOBODY ? self::NOBODY : self::uuid($owner),
            converted: in_array($request->query('converted'), [self::CONVERTED_ONLY, self::CONVERTED_TOO], true) ? $request->string('converted')->toString() : null,
            customFields: CustomFieldQuery::filtersFromRequest($request, $fields),
            view: $request->query('view') === self::VIEW_BOARD ? self::VIEW_BOARD : self::VIEW_TABLE,
        );
    }

    /**
     * @return array{view: string, search: ?string, status: ?string, source: ?string, owner: ?string, converted: ?string, custom_fields: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'view' => $this->view,
            'search' => $this->search,
            'status' => $this->statusId,
            'source' => $this->sourceId,
            'owner' => $this->ownerId,
            'converted' => $this->converted,
            'custom_fields' => $this->customFields,
        ];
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
