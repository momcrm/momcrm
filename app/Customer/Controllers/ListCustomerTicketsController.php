<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\Ticket\TicketListFilters;
use App\Ticket\TicketViewProps;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's tickets tab: the ticket views (list, board and table, with
 * the same filters as the tickets page) limited to the customer's tickets.
 */
final class ListCustomerTicketsController
{
    /**
     * @throws CouldNotFindCustomer
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);

        return Inertia::render('customers/workspace/tickets', [
            ...$workspace->props($request),
            ...TicketViewProps::for($request, TicketListFilters::fromRequest($request)->forCustomer($workspace->customerId())),
        ]);
    }
}
