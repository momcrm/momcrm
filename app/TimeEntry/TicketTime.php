<?php

declare(strict_types=1);

namespace App\TimeEntry;

use App\AccessRule\AccessActionEnum;
use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessEvaluator;
use App\Charge\Actions\FindCharge;
use App\Charge\Charge;
use App\Customer\Actions\FindCustomer;
use App\Product\Actions\FindProduct;
use App\Product\Product;
use App\Ticket\Ticket;
use App\TimeEntry\Actions\FindTimeEntry;
use App\User\UserEloquentModel;

/**
 * The time logged on a ticket, as the ticket drawer shows it: each entry with
 * who logged it and what its charge came to, the totals, and whether the user
 * may log time and bill it, with the products they can bill it at.
 */
final class TicketTime
{
    /**
     * @return array{
     *     entries: list<array{id: string, user_name: ?string, worked_on: ?string, minutes: int, note: ?string, billable: bool, charge: array{total_in_cents: int, currency: string, invoice: array{id: string, reference: string}|null}|null, can_delete: bool}>,
     *     total_minutes: int,
     *     billable_minutes: int,
     *     can_log: bool,
     *     can_bill: bool,
     *     currency: ?string,
     *     products: list<array{id: string, name: string, price_in_cents: int}>,
     * }
     */
    public static function forTicket(Ticket $ticket, UserEloquentModel $user): array
    {
        $teamId = $ticket->getTeamId()->toString();
        $entries = FindTimeEntry::forTicket($ticket->getId()->toString(), $teamId);
        $chargeIds = array_values(array_filter($entries->map(fn (TimeEntry $entry): ?string => $entry->getChargeId()->toNullableString())->all()));
        $charges = FindCharge::byIdsForTeam($chargeIds, $teamId)->keyBy(fn (Charge $charge): string => $charge->getId()->toString())->all();
        $billedOn = FindCharge::billedInvoices($chargeIds);
        $userIds = array_values(array_unique(array_filter($entries->map(fn (TimeEntry $entry): ?string => $entry->getUserId()->toNullableString())->all())));
        $names = $userIds === [] ? [] : UserEloquentModel::query()->whereKey($userIds)->get()->mapWithKeys(fn (UserEloquentModel $member): array => [$member->id => $member->name])->all();

        $customer = FindCustomer::byIdForTeam($ticket->getCustomerId()->toNullableString(), $teamId);
        $currency = $customer->isNull() ? null : $customer->getCurrency()->toEnum();
        $canLog = AccessEvaluator::allows($user, AccessResourceEnum::Ticket, AccessActionEnum::Update, $ticket);
        $canBill = $canLog && $currency !== null && AccessEvaluator::allows($user, AccessResourceEnum::Charge, AccessActionEnum::Create);

        return [
            'entries' => array_values($entries->map(function (TimeEntry $entry) use ($charges, $billedOn, $names, $ticket, $user): array {
                $chargeId = $entry->getChargeId()->toNullableString();
                $charge = $chargeId === null ? null : $charges[$chargeId] ?? null;
                $invoice = $chargeId === null ? null : $billedOn[$chargeId] ?? null;
                $userId = $entry->getUserId()->toNullableString();

                return [
                    'id' => $entry->getId()->toString(),
                    'user_name' => $userId === null ? null : $names[$userId] ?? null,
                    'worked_on' => $entry->getWorkedOn()->toNullableCarbon()?->toDateString(),
                    'minutes' => $entry->getMinutes()->toInteger(),
                    'note' => $entry->getNote()->toNullableString(),
                    'billable' => $entry->getBillable()->toBoolean(),
                    'charge' => $charge === null ? null : [
                        'total_in_cents' => $charge->totalInCents(),
                        'currency' => $charge->getCurrency()->toEnum()->value,
                        'invoice' => $invoice,
                    ],
                    'can_delete' => $invoice === null && TimeEntryAccess::mayDelete($user, $entry, $ticket, $charge ?? Charge::new()),
                ];
            })->all()),
            'total_minutes' => (int) $entries->sum(fn (TimeEntry $entry): int => $entry->getMinutes()->toInteger()),
            'billable_minutes' => (int) $entries->sum(fn (TimeEntry $entry): int => $entry->getBillable()->toBoolean() ? $entry->getMinutes()->toInteger() : 0),
            'can_log' => $canLog,
            'can_bill' => $canBill,
            'currency' => $currency?->value,
            'products' => $currency === null || ! $canBill
                ? []
                : array_values(FindProduct::listForTeam($teamId)
                    ->filter(fn (Product $product): bool => $product->priceIn($currency) !== null)
                    ->map(fn (Product $product): array => [
                        'id' => $product->getId()->toString(),
                        'name' => $product->getName()->toString(),
                        'price_in_cents' => (int) $product->priceIn($currency)?->priceInCents,
                    ])
                    ->all()),
        ];
    }
}
