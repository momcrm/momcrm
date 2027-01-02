<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Invoice\Actions\FindInvoice;
use App\Invoice\Invoice;
use App\Invoice\InvoiceStatusEnum;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_invoices')]
#[Description('List the team\'s invoices, 25 at a time, newest first. Every filter is optional and they narrow each other.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListInvoicesTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->string()->max(50)->description('An invoice number, with or without its prefix.'),
            'status' => $schema->string()->enum(array_column(InvoiceStatusEnum::cases(), 'value'))->description('`sent` invoices are the ones waiting to be paid. Each says whether it is overdue.'),
            'company_id' => $schema->string(),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'number' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::enum(InvoiceStatusEnum::class)],
            'company_id' => ['nullable', 'uuid'],
            'page' => self::PAGE_RULES,
        ]);

        $invoices = FindInvoice::paginateForTeam(
            (string) $this->person($request)->current_team_id,
            InvoiceStatusEnum::tryFrom(Types::nullableString($request->get('status')) ?? ''),
            Types::nullableString($request->get('number')),
            Types::nullableString($request->get('company_id')),
            self::PER_PAGE,
            self::pageAskedFor($request),
        );

        return self::listing('invoices', $invoices, fn (Invoice $invoice): array => self::item(FindInvoice::listItem($invoice)));
    }

    /**
     * @param  array<string, mixed>  $invoice  As FindInvoice::listItem() gives it.
     * @return array<string, mixed>
     */
    public static function item(array $invoice): array
    {
        return [
            ...self::only($invoice, ['id', 'number', 'reference', 'status', 'is_overdue', 'issued_on', 'due_on', 'currency', 'total_in_cents', 'paid_in_cents', 'balance_in_cents']),
            'company' => self::linked(Types::nullableString($invoice['customer_id']), Types::nullableString($invoice['customer_name'])),
            'url' => route('invoices.show', Types::string($invoice['id'])),
        ];
    }
}
