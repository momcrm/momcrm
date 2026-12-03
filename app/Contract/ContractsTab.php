<?php

declare(strict_types=1);

namespace App\Contract;

use Illuminate\Support\Uri;

/**
 * Where a change to a contract goes back to: its customer's Contracts tab as
 * the person left it, with its filters and sort.
 */
final class ContractsTab
{
    /**
     * The tab as it was, naming the contract to open there or, without one,
     * opening none.
     */
    public static function returnTo(string $customerId, ?string $openContractId = null): string
    {
        $tab = Uri::of(route('customers.contracts', $customerId));
        $previous = Uri::of(url()->previous());
        $back = ($previous->path() === $tab->path() ? $previous : $tab)->withoutQuery(['contract']);

        return ($openContractId === null ? $back : $back->withQuery(['contract' => $openContractId]))->value();
    }
}
