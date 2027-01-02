<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Invoice\Actions\FindInvoice;
use App\Invoice\InvoiceDocument;
use App\InvoiceItem\InvoiceItem;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_invoice')]
#[Description('Get one invoice with its lines, tax and what has been paid.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetInvoiceTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The invoice id, from `list_invoices` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $teamId = (string) $this->person($request)->current_team_id;
        $invoice = FindInvoice::byIdForTeam(Types::string($request->get('id')), $teamId);

        if ($invoice->isNull()) {
            return Response::error(__('There is no such invoice in this team.'));
        }

        $document = InvoiceDocument::for($invoice);

        return Response::structured([
            ...ListInvoicesTool::item([
                ...$invoice->toSummary(),
                ...$document->totals->toArray(),
                'balance_in_cents' => $invoice->balanceAfter($document->totals),
                'customer_name' => $document->customer->getName()->toNullableString(),
            ]),
            ...self::only($invoice->toSummary(), ['purchase_order', 'notes', 'sent_at', 'emailed_at', 'paid_at']),
            'subtotal_in_cents' => $document->totals->subtotalInCents,
            'tax_in_cents' => $document->totals->taxInCents,
            'lines' => array_values($document->items->map(fn (InvoiceItem $item): array => self::only(
                $item->toSummary(),
                ['description', 'quantity', 'unit_price_in_cents', 'line_total_in_cents', 'rental_starts_on', 'rental_ends_on'],
            ))->all()),
        ]);
    }
}
