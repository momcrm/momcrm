<?php

declare(strict_types=1);

namespace App\Customer\Import;

use RuntimeException;

/**
 * A CSV of companies with a column we can't place from its heading, or no
 * column for the company name. Carries what the person needs to say which
 * column is which: the headings, the first rows, our guess, and the fields
 * a column can fill.
 */
final class CustomerImportNeedsColumns extends RuntimeException
{
    /** How many rows are shown under the headings. */
    public const int PREVIEW_ROWS = 5;

    /**
     * @param  list<string>  $headings
     * @param  list<list<string>>  $rows
     * @param  list<string>  $guess
     * @param  list<array{key: string, label: string, group: string}>  $fields
     */
    public function __construct(
        public readonly string $fileName,
        public readonly array $headings,
        public readonly array $rows,
        public readonly array $guess,
        public readonly array $fields,
    ) {
        parent::__construct(__('Say which columns of :file hold what.', ['file' => $fileName]));
    }

    /**
     * @return array{file: string, headings: list<string>, rows: list<list<string>>, guess: list<string>, fields: list<array{key: string, label: string, group: string}>}
     */
    public function toArray(): array
    {
        return [
            'file' => $this->fileName,
            'headings' => $this->headings,
            'rows' => $this->rows,
            'guess' => $this->guess,
            'fields' => $this->fields,
        ];
    }
}
