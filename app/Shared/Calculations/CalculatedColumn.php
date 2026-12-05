<?php

declare(strict_types=1);

namespace App\Shared\Calculations;

/**
 * A list column as SQL a figure can be worked out over: an expression on a
 * row of the list's query, the values it binds, and what kind of value it is.
 * The expression is written by the app, never taken from a request.
 */
final readonly class CalculatedColumn
{
    /**
     * @param  literal-string  $expression
     * @param  list<string>  $bindings
     */
    public function __construct(
        public string $expression,
        public ColumnKindEnum $kind,
        public array $bindings = [],
    ) {}

    /**
     * @param  literal-string  $column
     */
    public static function text(string $column): self
    {
        return new self($column, ColumnKindEnum::Text);
    }

    /**
     * @param  literal-string  $column
     */
    public static function number(string $column): self
    {
        return new self($column, ColumnKindEnum::Number);
    }

    /**
     * @param  literal-string  $column
     */
    public static function date(string $column): self
    {
        return new self($column, ColumnKindEnum::Date);
    }

    /**
     * A yes-or-no database column, which holds a value for the footer only
     * when it is yes: false counts as empty, as an unticked checkbox does.
     *
     * @param  literal-string  $column
     */
    public static function boolean(string $column): self
    {
        return new self("case when {$column} then 1 end", ColumnKindEnum::Boolean);
    }
}
