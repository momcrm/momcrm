<?php

declare(strict_types=1);

namespace App\Search;

use App\Article\Actions\FindArticle;
use App\Article\Article;
use App\Contact\Actions\FindContact;
use App\Contact\Contact;
use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\CustomObject;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\DealListFilters;
use App\Invoice\Actions\FindInvoice;
use App\Invoice\Invoice;
use App\Lead\Actions\FindLead;
use App\Lead\Lead;
use App\Lead\LeadListFilters;
use App\Project\Actions\FindProject;
use App\Project\Project;
use App\Record\Actions\FindRecord;
use App\Ticket\Actions\FindTicket;
use App\Ticket\Ticket;

/**
 * Finds a team's records by a search term, a few of each kind, as far as the
 * person may see them. The command palette and AI apps both use it.
 *
 * @phpstan-type SearchHit array{id: string, title: string, subtitle: ?string, url: string}
 * @phpstan-type TicketHit array{id: string, number: int, title: string, status_id: ?string, subtitle: ?string, url: string}
 */
final class WorkspaceSearch
{
    private const int RESULTS_PER_GROUP = 5;

    /**
     * @param  ?string  $unsearchedConnectorType  A kind of account whose emails' subjects the search leaves out (TicketSearch).
     * @return array{tickets: array<int, TicketHit>, projects: array<int, SearchHit>, customers: array<int, SearchHit>, contacts: array<int, SearchHit>, leads: array<int, SearchHit>, deals: array<int, SearchHit>, records: array<int, SearchHit>, articles: array<int, SearchHit>, invoices: array<int, SearchHit>}
     */
    public static function for(string $teamId, string $userId, string $term, ?string $unsearchedConnectorType = null): array
    {
        return [
            'tickets' => self::tickets($teamId, $term, $unsearchedConnectorType),
            'projects' => FindProject::listForTeam($teamId, $userId, $term)
                ->take(self::RESULTS_PER_GROUP)
                ->map(fn (Project $project): array => [
                    'id' => $project->getId()->toString(),
                    'title' => $project->getName()->toString(),
                    'subtitle' => $project->getCustomer()->toNullableData()?->getName()->toString(),
                    'url' => route('projects.show', $project->getId()->toString()),
                ])
                ->values()
                ->all(),
            'customers' => FindCustomer::paginateForTeam($teamId, $term, perPage: self::RESULTS_PER_GROUP)
                ->getCollection()
                ->map(fn (Customer $customer): array => [
                    'id' => $customer->getId()->toString(),
                    'title' => $customer->getName()->toString(),
                    'subtitle' => $customer->getEmail()->toNullableString(),
                    'url' => route('customers.show', $customer->getId()->toString()),
                ])
                ->all(),
            'contacts' => FindContact::paginateForTeam($teamId, $term, self::RESULTS_PER_GROUP)
                ->getCollection()
                ->map(fn (Contact $contact): array => [
                    'id' => $contact->getId()->toString(),
                    'title' => $contact->getFullName(),
                    'subtitle' => $contact->getCustomer()->toNullableData()?->getName()->toString(),
                    'url' => route('contacts.edit', $contact->getId()->toString()),
                ])
                ->all(),
            'leads' => FindLead::paginateForTeam($teamId, new LeadListFilters(search: $term, converted: LeadListFilters::CONVERTED_TOO), perPage: self::RESULTS_PER_GROUP)
                ->getCollection()
                ->map(fn (Lead $lead): array => [
                    'id' => $lead->getId()->toString(),
                    'title' => $lead->getDisplayName(),
                    'subtitle' => $lead->getFullName() === '' ? $lead->getEmail()->toNullableString() : $lead->getOrganization()->toNullableString(),
                    'url' => route('leads.show', $lead->getId()->toString()),
                ])
                ->all(),
            'deals' => self::deals($teamId, $term),
            'records' => self::records($teamId, $term),
            'articles' => FindArticle::searchVisible($teamId, $userId, $term, self::RESULTS_PER_GROUP)
                ->map(fn (Article $article): array => [
                    'id' => $article->getId()->toString(),
                    'title' => $article->getTitle()->toString(),
                    'subtitle' => $article->getSummary()->toNullableString(),
                    'url' => route('articles.show', $article->getId()->toString()),
                ])
                ->values()
                ->all(),
            'invoices' => preg_match('/\d/', $term) === 1
                ? FindInvoice::paginateForTeam($teamId, search: $term, perPage: self::RESULTS_PER_GROUP)
                    ->getCollection()
                    ->map(fn (Invoice $invoice): array => [
                        'id' => $invoice->getId()->toString(),
                        'title' => "Invoice #{$invoice->getNumber()->toInteger()}",
                        'subtitle' => $invoice->getCustomer()->toNullableData()?->getName()->toString(),
                        'url' => route('invoices.show', $invoice->getId()->toString()),
                    ])
                    ->all()
                : [],
        ];
    }

    /**
     * Deals matching the term, each with its company, or else its contact,
     * beneath.
     *
     * @return list<array{id: string, title: string, subtitle: ?string, url: string}>
     */
    private static function deals(string $teamId, string $term): array
    {
        $deals = FindDeal::paginateForTeam($teamId, new DealListFilters(search: $term), perPage: self::RESULTS_PER_GROUP)->items();
        $names = FindDeal::partyNamesForTeam($teamId, $deals);

        return array_map(fn (Deal $deal): array => [
            'id' => $deal->getId()->toString(),
            'title' => $deal->getDisplayName(),
            'subtitle' => $names['customers'][$deal->getCustomerId()->toNullableString() ?? '']
                ?? $names['contacts'][$deal->getContactId()->toNullableString() ?? '']
                ?? null,
            'url' => route('deals.show', $deal->getId()->toString()),
        ], array_values($deals));
    }

    /**
     * Records of the team's live custom objects, each under its object's name.
     *
     * @return list<array{id: string, title: string, subtitle: string, url: string}>
     */
    private static function records(string $teamId, string $term): array
    {
        $objects = FindCustomObject::listForTeam($teamId);
        $hits = [];

        foreach (FindRecord::searchForTeam($teamId, $term, $objects->ids(), self::RESULTS_PER_GROUP) as $record) {
            $object = $objects->first(fn (CustomObject $object): bool => $record->getObjectId()->equalsTo($object->getId()->toString()));

            $hits[] = [
                'id' => $record->getId()->toString(),
                'title' => $record->getName()->toString(),
                'subtitle' => $object->getNamePlural()->toString(),
                'url' => route('records.show', [$object->getId()->toString(), $record->getId()->toString()]),
            ];
        }

        return $hits;
    }

    /**
     * Tickets matching the term, or the most recent ones without one.
     *
     * @return array<int, TicketHit>
     */
    public static function tickets(string $teamId, ?string $term, ?string $unsearchedConnectorType = null): array
    {
        return FindTicket::paginateForTeam($teamId, FindTicket::FILTER_ALL, $term, perPage: self::RESULTS_PER_GROUP, unsearchedConnectorType: $unsearchedConnectorType)
            ->getCollection()
            ->map(fn (Ticket $ticket): array => [
                'id' => $ticket->getId()->toString(),
                'number' => $ticket->getNumber()->toInteger(),
                'title' => $ticket->getTitle()->toString(),
                'status_id' => $ticket->getStatusId()->toNullableString(),
                'subtitle' => $ticket->getCustomer()->toNullableData()?->getName()->toString() ?? $ticket->getProject()->toNullableData()?->getName()->toString(),
                'url' => route('tickets.show', $ticket->getId()->toString()),
            ])
            ->values()
            ->all();
    }
}
