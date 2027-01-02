<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Group\Actions\FindGroup;

/**
 * The names behind the ids on a ticket. An app reads names, and needs the ids
 * to ask for more, so tools give both.
 */
final readonly class TicketNames
{
    /**
     * @param  array<string, string>  $names
     */
    private function __construct(private array $names) {}

    public static function forTeam(string $teamId): self
    {
        $names = [];

        foreach ([ChoiceListEnum::TicketStatus, ChoiceListEnum::TicketPriority, ChoiceListEnum::TicketType] as $list) {
            foreach (FindChoice::listForTeam($teamId, $list, withArchived: true) as $choice) {
                $names[$choice->getId()->toString()] = $choice->getName()->toString();
            }
        }

        foreach (FindGroup::optionsForTeam($teamId) as $group) {
            $names[$group['id']] = $group['name'];
        }

        return new self($names);
    }

    /**
     * @return array{id: string, name: ?string}|null
     */
    public function named(?string $id): ?array
    {
        return $id === null ? null : ['id' => $id, 'name' => $this->names[$id] ?? null];
    }
}
