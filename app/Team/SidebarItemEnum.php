<?php

declare(strict_types=1);

namespace App\Team;

use App\Shared\Traits\Enum;

/**
 * Everything the sidebar can show. A link goes in one of the sidebar's
 * sections; a block is a section of its own, such as Favorites, whose
 * entries change with the team's records.
 *
 * Keys are stored in teams' saved sidebars, so never change one.
 */
enum SidebarItemEnum: string
{
    use Enum;

    case Home = 'home';
    case Inbox = 'inbox';
    case MyTickets = 'my-tickets';
    case Overview = 'overview';
    case Projects = 'projects';
    case Tickets = 'tickets';
    case Calendar = 'calendar';
    case Timeline = 'timeline';
    case KnowledgeBase = 'knowledge-base';
    case Attendance = 'attendance';
    case Members = 'members';
    case Customers = 'customers';
    case Contacts = 'contacts';
    case Leads = 'leads';
    case Deals = 'deals';
    case Segments = 'segments';
    case Broadcasts = 'broadcasts';
    case Sequences = 'sequences';
    case Services = 'services';
    case Invoices = 'invoices';
    case Payments = 'payments';
    case BankFeeds = 'bank-feeds';
    case FavoritesBlock = 'favorites';
    case RecentProjectsBlock = 'recent-projects';
    case GroupsBlock = 'groups';
    case ObjectsBlock = 'objects';

    public function isBlock(): bool
    {
        return match ($this) {
            self::FavoritesBlock, self::RecentProjectsBlock, self::GroupsBlock, self::ObjectsBlock => true,
            default => false,
        };
    }
}
