<?php

declare(strict_types=1);

namespace App\SlaPolicy;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Customer\CustomerEloquentModel;
use App\Shared\Types;
use App\WorkSchedule\WorkScheduleEloquentModel;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * What a policy's form must hold: a name, its hours and time zone, a target
 * in minutes for each priority it times, and the companies held to it.
 */
final class SlaPolicyValidationRules
{
    /** The longest target: a year of minutes. */
    public const int MAX_MINUTES = 525600;

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function for(string $teamId): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'is_default' => ['boolean'],
            'work_schedule_id' => ['nullable', 'uuid', Rule::exists((new WorkScheduleEloquentModel)->getTable(), 'id')->where('team_id', $teamId)],
            'timezone' => ['required', 'string', 'timezone:all'],
            'targets' => ['present', 'array'],
            'targets.*' => ['array:response,resolution'],
            'targets.*.response' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_MINUTES],
            'targets.*.resolution' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_MINUTES],
            'customer_ids' => ['array'],
            'customer_ids.*' => ['uuid', Rule::exists((new CustomerEloquentModel)->getTable(), 'id')->where('team_id', $teamId)],
        ];
    }

    /**
     * Targets must be for the team's own priorities, and a ticket can't be
     * due to be resolved before it is due a first response.
     */
    public static function check(Validator $validator, string $teamId): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $targets = $validator->getData()['targets'] ?? [];
        $priorityIds = FindChoice::listForTeam($teamId, ChoiceListEnum::TicketPriority, withArchived: true)
            ->map(fn (mixed $choice): string => Types::string($choice->getId()->toString()))
            ->all();

        foreach (is_array($targets) ? $targets : [] as $priorityId => $target) {
            if (! in_array((string) $priorityId, $priorityIds, true)) {
                $validator->errors()->add('targets', __('Choose one of your ticket priorities.'));

                return;
            }

            $response = is_array($target) ? ($target['response'] ?? null) : null;
            $resolution = is_array($target) ? ($target['resolution'] ?? null) : null;

            if (is_numeric($response) && is_numeric($resolution) && (int) $resolution < (int) $response) {
                $validator->errors()->add("targets.{$priorityId}.resolution", __('Resolution can\'t be due before the first response.'));
            }
        }
    }

    /**
     * The policy the validated input describes, its untimed priorities left out.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fill(SlaPolicy $policy, array $validated): SlaPolicy
    {
        $targets = [];

        foreach (is_array($validated['targets'] ?? null) ? $validated['targets'] : [] as $priorityId => $target) {
            $response = is_array($target) && is_numeric($target['response'] ?? null) ? (int) $target['response'] : null;
            $resolution = is_array($target) && is_numeric($target['resolution'] ?? null) ? (int) $target['resolution'] : null;

            if ($response !== null || $resolution !== null) {
                $targets[(string) $priorityId] = ['response' => $response, 'resolution' => $resolution];
            }
        }

        return $policy
            ->setName($validated['name'] ?? null)
            ->setIsDefault((bool) ($validated['is_default'] ?? false))
            ->setWorkScheduleId($validated['work_schedule_id'] ?? null)
            ->setTimezone($validated['timezone'] ?? null)
            ->setTargets($targets);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<string>
     */
    public static function customerIds(array $validated): array
    {
        $ids = $validated['customer_ids'] ?? [];

        return is_array($ids) ? array_values(array_unique(array_map(Types::string(...), $ids))) : [];
    }
}
