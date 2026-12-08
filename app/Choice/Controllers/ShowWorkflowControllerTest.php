<?php

declare(strict_types=1);

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Customer\CustomerEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("shows the owner the team's lists with how many tickets use each choice", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    [$ticket] = TicketEloquentModel::factory()->count(2)->create(['team_id' => $owner->current_team_id])->all();
    $ticket->labels()->attach(FindChoice::byNameForTeam($owner->current_team_id, ChoiceListEnum::Label, 'Hardware')->getId()->toString());
    CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'type_id' => FindChoice::byNameForTeam($owner->current_team_id, ChoiceListEnum::CustomerType, 'Residential')->getId()->toString()]);

    actingAs($owner)
        ->get(route('workflow.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/workflow')
            ->where('current', null)
            ->where('lists.0.value', 'ticket_status')
            ->where('lists.0.categories', [['value' => 'closed', 'label' => 'Closed'], ['value' => 'open', 'label' => 'Open']])
            ->where('lists.0.choices.0.name', 'New')
            ->where('lists.0.choices.0.usage', 2)
            ->where('lists.0.choices.4.usage', 0)
            ->where('lists.1.value', 'ticket_priority')
            ->where('lists.1.icons.0', 'chevrons-up')
            ->where('lists.1.categories', [])
            ->where('lists.1.is_optional', false)
            ->where('lists.2.value', 'ticket_type')
            ->where('lists.2.is_optional', true)
            ->where('lists.2.choices.0.name', 'Incident')
            ->where('lists.3.value', 'label')
            ->where('lists.3.is_optional', true)
            ->where('lists.3.choices.0.name', 'Hardware')
            ->where('lists.3.choices.0.usage', 1)
            ->where('lists.3.choices.1.usage', 0)
            ->where('lists.4.value', 'customer_type')
            ->where('lists.4.label', 'Company types')
            ->where('lists.4.is_optional', true)
            ->where('lists.4.choices.0.name', 'Business')
            ->where('lists.4.choices.0.usage', 0)
            ->where('lists.4.choices.1.usage', 1)
            ->where('lists.5.value', 'contact_role')
            ->where('lists.6.value', 'lead_status')
            ->where('lists.6.categories', [['value' => 'open', 'label' => 'Open'], ['value' => 'won', 'label' => 'Qualified'], ['value' => 'lost', 'label' => 'Lost']])
            ->where('lists.6.choices.0.name', 'New')
            ->where('lists.6.has_probability', false)
            ->where('lists.7.value', 'deal_status')
            ->where('lists.7.has_probability', true)
            ->where('lists.7.categories', [['value' => 'open', 'label' => 'Open'], ['value' => 'won', 'label' => 'Won'], ['value' => 'lost', 'label' => 'Lost']])
            ->where('lists.7.choices.0.name', 'Qualification')
            ->where('lists.7.choices.0.probability', 10)
            ->where('lists.8.value', 'lead_source')
            ->where('lists.8.is_optional', true)
            ->where('lists.9.value', 'lost_reason')
            ->where('lists.10.value', 'leave_type'),
        );
});

it('opens the list named in the query, ignoring an unknown one', function (string $list, ?string $current): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->get(route('workflow.edit', ['list' => $list]))
        ->assertInertia(fn (Assert $page) => $page->where('current', $current));
})->with([
    'a list' => ['ticket_type', 'ticket_type'],
    'company types' => ['customer_type', 'customer_type'],
    'an unknown list' => ['nope', null],
]);

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('workflow.edit'))->assertForbidden();
});
