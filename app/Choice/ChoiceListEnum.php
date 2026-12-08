<?php

declare(strict_types=1);

namespace App\Choice;

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\Deal\DealStatusCategoryEnum;
use App\Lead\LeadEloquentModel;
use App\Lead\LeadStatusCategoryEnum;
use App\LeaveRequest\LeaveRequestEloquentModel;
use App\Shared\HuePalette;
use App\Shared\Table;
use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;
use App\Ticket\TicketEloquentModel;
use App\Ticket\TicketStatusCategoryEnum;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;

/**
 * The lists a team can customise. Each list says which categories its
 * choices may have and which choices a new team starts with.
 */
enum ChoiceListEnum: string
{
    use Enum;
    use EnumOptions;

    case ContactRole = 'contact_role';
    case CustomerType = 'customer_type';
    case DealStatus = 'deal_status';
    case Label = 'label';
    case LeadSource = 'lead_source';
    case LeadStatus = 'lead_status';
    case LeaveType = 'leave_type';
    case LostReason = 'lost_reason';
    case TicketPriority = 'ticket_priority';
    case TicketStatus = 'ticket_status';
    case TicketType = 'ticket_type';

    public function label(): string
    {
        return match ($this) {
            self::ContactRole => 'Contact roles',
            self::CustomerType => 'Company types',
            self::DealStatus => 'Deal statuses',
            self::Label => 'Labels',
            self::LeadSource => 'Lead sources',
            self::LeadStatus => 'Lead statuses',
            self::LeaveType => 'Leave types',
            self::LostReason => 'Lost reasons',
            self::TicketPriority => 'Ticket priorities',
            self::TicketStatus => 'Ticket statuses',
            self::TicketType => 'Ticket types',
        };
    }

    /**
     * What the list is for, in a sentence, for the Workflow page.
     */
    public function description(): string
    {
        return match ($this) {
            self::ContactRole => "What a company's contact looks after, so portal access rules can give each role its own access.",
            self::CustomerType => 'What kind of company each one is, for sorting and filtering the company list.',
            self::DealStatus => 'Where a deal is in your sales process, with how likely a deal there is to be won.',
            self::Label => 'Tags for sorting and finding tickets, projects, assets and articles. Each can have several.',
            self::LeadSource => 'Where a lead or deal came from, such as your website or a referral.',
            self::LeadStatus => 'Where a lead is in your sales process, grouped by whether it is still being worked, qualified or lost.',
            self::LeaveType => 'The kinds of time off people can ask for, such as annual or sick leave.',
            self::LostReason => 'Why a lead or deal was given up, picked when it moves to a lost status.',
            self::TicketPriority => 'How urgent a ticket is, most urgent first.',
            self::TicketStatus => 'Where a ticket is in its life, grouped by whether it is still open.',
            self::TicketType => 'What kind of request a ticket is.',
        };
    }

    /**
     * The enum of categories its choices are sorted into, or null when the list
     * has none. Every category needs at least one choice and a default.
     *
     * @return class-string<BackedEnum>|null
     */
    public function categoryEnum(): ?string
    {
        return match ($this) {
            self::ContactRole, self::CustomerType, self::Label, self::LeadSource, self::LeaveType, self::LostReason, self::TicketPriority, self::TicketType => null,
            self::DealStatus => DealStatusCategoryEnum::class,
            self::LeadStatus => LeadStatusCategoryEnum::class,
            self::TicketStatus => TicketStatusCategoryEnum::class,
        };
    }

    /**
     * The categories its choices may have, with labels, for pickers.
     *
     * @return list<array{value: string, label: string}>
     */
    public function categoryOptions(): array
    {
        return match ($this) {
            self::ContactRole, self::CustomerType, self::Label, self::LeadSource, self::LeaveType, self::LostReason, self::TicketPriority, self::TicketType => [],
            self::DealStatus => DealStatusCategoryEnum::options(),
            self::LeadStatus => LeadStatusCategoryEnum::options(),
            self::TicketStatus => TicketStatusCategoryEnum::options(),
        };
    }

    /**
     * The icons its choices may show, or none when the list has no icons.
     *
     * @return list<string>
     */
    public function icons(): array
    {
        return match ($this) {
            self::TicketPriority => ['chevrons-up', 'chevron-up', 'equal', 'chevron-down', 'minus'],
            self::ContactRole, self::CustomerType, self::DealStatus, self::Label, self::LeadSource, self::LeadStatus, self::LeaveType, self::LostReason, self::TicketStatus, self::TicketType => [],
        };
    }

    /**
     * Where records point at the list's choices, so archiving one can move
     * them and deleting one can count or clear them. A pivot table links many
     * choices to one record and has no team column of its own.
     *
     * @return list<array{table: Table, column: string, isPivot: bool, model: class-string<Model>}>
     */
    public function usages(): array
    {
        return match ($this) {
            self::ContactRole => [['table' => Table::Contacts, 'column' => 'contact_role_id', 'isPivot' => false, 'model' => ContactEloquentModel::class]],
            self::CustomerType => [['table' => Table::Customers, 'column' => 'type_id', 'isPivot' => false, 'model' => CustomerEloquentModel::class]],
            self::DealStatus => [['table' => Table::Deals, 'column' => 'status_id', 'isPivot' => false, 'model' => DealEloquentModel::class]],
            self::Label => array_values(array_map(
                fn (LabelTargetEnum $target): array => ['table' => $target->table(), 'column' => 'label_id', 'isPivot' => true, 'model' => $target->modelClass()],
                LabelTargetEnum::cases(),
            )),
            self::LeadSource => [
                ['table' => Table::Leads, 'column' => 'source_id', 'isPivot' => false, 'model' => LeadEloquentModel::class],
                ['table' => Table::Deals, 'column' => 'source_id', 'isPivot' => false, 'model' => DealEloquentModel::class],
            ],
            self::LeadStatus => [['table' => Table::Leads, 'column' => 'status_id', 'isPivot' => false, 'model' => LeadEloquentModel::class]],
            self::LostReason => [
                ['table' => Table::Leads, 'column' => 'lost_reason_id', 'isPivot' => false, 'model' => LeadEloquentModel::class],
                ['table' => Table::Deals, 'column' => 'lost_reason_id', 'isPivot' => false, 'model' => DealEloquentModel::class],
            ],
            self::LeaveType => [['table' => Table::LeaveRequests, 'column' => 'leave_type_id', 'isPivot' => false, 'model' => LeaveRequestEloquentModel::class]],
            self::TicketPriority => [['table' => Table::Tickets, 'column' => 'priority_id', 'isPivot' => false, 'model' => TicketEloquentModel::class]],
            self::TicketStatus => [['table' => Table::Tickets, 'column' => 'status_id', 'isPivot' => false, 'model' => TicketEloquentModel::class]],
            self::TicketType => [['table' => Table::Tickets, 'column' => 'type_id', 'isPivot' => false, 'model' => TicketEloquentModel::class]],
        };
    }

    /**
     * Whether a record may have none of the list's choices, as a ticket may
     * have no labels or type. Such a list has no default, any of
     * its choices can be archived, and deleting one simply takes it off the
     * records that have it.
     */
    public function isOptional(): bool
    {
        return match ($this) {
            self::ContactRole, self::CustomerType, self::Label, self::LeadSource, self::LostReason, self::TicketType => true,
            self::DealStatus, self::LeadStatus, self::LeaveType, self::TicketPriority, self::TicketStatus => false,
        };
    }

    /**
     * The categories its choices may have, as stored values.
     *
     * @return array<int, string>
     */
    public function categories(): array
    {
        $enum = $this->categoryEnum();

        return $enum === null
            ? []
            : array_map(fn (BackedEnum $case): string => (string) $case->value, $enum::cases());
    }

    /**
     * The choices a new team starts with, top to bottom.
     *
     * @return array<int, array{name: string, hue: ?int, icon: ?string, category: ?string, is_default: bool}>
     */
    public function defaults(): array
    {
        return match ($this) {
            self::ContactRole => [
                ['name' => 'Admin', 'hue' => HuePalette::VIOLET, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Billing', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Technical', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
            self::CustomerType => [
                ['name' => 'Business', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Residential', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
            self::DealStatus => [
                ['name' => 'Qualification', 'hue' => null, 'icon' => null, 'category' => DealStatusCategoryEnum::Open->value, 'is_default' => true],
                ['name' => 'Demo', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => DealStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Proposal', 'hue' => HuePalette::INDIGO, 'icon' => null, 'category' => DealStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Negotiation', 'hue' => HuePalette::AMBER, 'icon' => null, 'category' => DealStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Ready to close', 'hue' => HuePalette::ORANGE, 'icon' => null, 'category' => DealStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Won', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => DealStatusCategoryEnum::Won->value, 'is_default' => true],
                ['name' => 'Lost', 'hue' => HuePalette::RED, 'icon' => null, 'category' => DealStatusCategoryEnum::Lost->value, 'is_default' => true],
            ],
            self::Label => [
                ['name' => 'Hardware', 'hue' => HuePalette::AMBER, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Software', 'hue' => HuePalette::INDIGO, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Network', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Security', 'hue' => HuePalette::RED, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Billing', 'hue' => HuePalette::VIOLET, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Onboarding', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
            self::LeadSource => [
                ['name' => 'Website', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Web form', 'hue' => HuePalette::CYAN, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Referral', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Existing customer', 'hue' => HuePalette::INDIGO, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Cold call', 'hue' => HuePalette::AMBER, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Email', 'hue' => HuePalette::TEAL, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Advertisement', 'hue' => HuePalette::PINK, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Event', 'hue' => HuePalette::VIOLET, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
            self::LeadStatus => [
                ['name' => 'New', 'hue' => null, 'icon' => null, 'category' => LeadStatusCategoryEnum::Open->value, 'is_default' => true],
                ['name' => 'Contacted', 'hue' => HuePalette::ORANGE, 'icon' => null, 'category' => LeadStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Nurture', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => LeadStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Qualified', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => LeadStatusCategoryEnum::Won->value, 'is_default' => true],
                ['name' => 'Unqualified', 'hue' => HuePalette::RED, 'icon' => null, 'category' => LeadStatusCategoryEnum::Lost->value, 'is_default' => true],
                ['name' => 'Junk', 'hue' => HuePalette::VIOLET, 'icon' => null, 'category' => LeadStatusCategoryEnum::Lost->value, 'is_default' => false],
            ],
            self::LostReason => [
                ['name' => 'Pricing', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Competition', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Budget', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Missing features', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'No decision maker', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Unresponsive', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Poor fit', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Other', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
            self::LeaveType => [
                ['name' => 'Annual leave', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => null, 'is_default' => true],
                ['name' => 'Sick leave', 'hue' => HuePalette::ROSE, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Personal leave', 'hue' => HuePalette::VIOLET, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Unpaid leave', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
            self::TicketPriority => [
                ['name' => 'Urgent', 'hue' => HuePalette::ROSE, 'icon' => 'chevrons-up', 'category' => null, 'is_default' => false],
                ['name' => 'High', 'hue' => HuePalette::AMBER, 'icon' => 'chevron-up', 'category' => null, 'is_default' => false],
                ['name' => 'Normal', 'hue' => null, 'icon' => 'equal', 'category' => null, 'is_default' => true],
                ['name' => 'Low', 'hue' => null, 'icon' => 'chevron-down', 'category' => null, 'is_default' => false],
            ],
            self::TicketStatus => [
                ['name' => 'New', 'hue' => null, 'icon' => null, 'category' => TicketStatusCategoryEnum::Open->value, 'is_default' => true],
                ['name' => 'In progress', 'hue' => HuePalette::INDIGO, 'icon' => null, 'category' => TicketStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Waiting on customer', 'hue' => HuePalette::AMBER, 'icon' => null, 'category' => TicketStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Waiting on supplier', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => TicketStatusCategoryEnum::Open->value, 'is_default' => false],
                ['name' => 'Closed', 'hue' => HuePalette::GREEN, 'icon' => null, 'category' => TicketStatusCategoryEnum::Closed->value, 'is_default' => true],
            ],
            self::TicketType => [
                ['name' => 'Incident', 'hue' => HuePalette::RED, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Service request', 'hue' => HuePalette::BLUE, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Question', 'hue' => HuePalette::AMBER, 'icon' => null, 'category' => null, 'is_default' => false],
                ['name' => 'Task', 'hue' => null, 'icon' => null, 'category' => null, 'is_default' => false],
            ],
        };
    }

    /**
     * Whether its choices say how likely a record in them is to be won, as
     * deal statuses do. Moving a deal to a status sets its probability.
     */
    public function hasProbability(): bool
    {
        return $this === self::DealStatus;
    }

    /**
     * The probability, in percent, of each default choice that has one, by
     * name.
     *
     * @return array<string, int>
     */
    public function probabilities(): array
    {
        return match ($this) {
            self::DealStatus => [
                'Qualification' => 10,
                'Demo' => 25,
                'Proposal' => 50,
                'Negotiation' => 70,
                'Ready to close' => 90,
                'Won' => 100,
                'Lost' => 0,
            ],
            default => [],
        };
    }
}
