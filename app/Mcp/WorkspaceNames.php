<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Group\Actions\FindGroup;
use App\TeamUser\Actions\FindTeamMembers;

/**
 * The names behind the ids on a record: its status and other choices, its
 * group and the members on it. An app reads names, and needs the ids to ask
 * for more, so tools give both.
 */
final readonly class WorkspaceNames
{
    /**
     * @param  array<string, string>  $names
     */
    private function __construct(private array $names) {}

    /**
     * The names of the team's members and groups, and of what is in the given
     * lists, archived choices included.
     */
    public static function forTeam(string $teamId, ChoiceListEnum ...$lists): self
    {
        $names = [];

        foreach ($lists as $list) {
            foreach (FindChoice::listForTeam($teamId, $list, withArchived: true) as $choice) {
                $names[$choice->getId()->toString()] = $choice->getName()->toString();
            }
        }

        foreach ([...FindGroup::optionsForTeam($teamId), ...FindTeamMembers::optionsForTeam($teamId)] as $option) {
            $names[$option['id']] = $option['name'];
        }

        return new self($names);
    }

    public static function forTickets(string $teamId): self
    {
        return self::forTeam($teamId, ChoiceListEnum::TicketStatus, ChoiceListEnum::TicketPriority, ChoiceListEnum::TicketType);
    }

    /**
     * For leads and deals, which share their sources and lost reasons.
     */
    public static function forSales(string $teamId): self
    {
        return self::forTeam($teamId, ChoiceListEnum::LeadStatus, ChoiceListEnum::DealStatus, ChoiceListEnum::LeadSource, ChoiceListEnum::LostReason);
    }

    /**
     * @return array{id: string, name: ?string}|null
     */
    public function named(?string $id): ?array
    {
        return $id === null ? null : ['id' => $id, 'name' => $this->names[$id] ?? null];
    }
}
