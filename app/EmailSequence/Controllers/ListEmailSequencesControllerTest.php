<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists the team's sequences by name with how their people are getting on", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'New leads']);
    $welcome = EmailSequenceEloquentModel::factory()->to($segment)->active()->create(['name' => 'Welcome']);
    EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'A draft']);
    EmailSequenceEloquentModel::factory()->create(['name' => 'Another team']);
    EmailSequenceStepEloquentModel::factory()->of($welcome, 0)->create();
    EmailSequenceStepEloquentModel::factory()->of($welcome, 1)->create();
    EmailSequenceMemberEloquentModel::factory()->of($welcome)->count(2)->create();
    EmailSequenceMemberEloquentModel::factory()->of($welcome)->finished(2)->create();
    EmailSequenceMemberEloquentModel::factory()->of($welcome)->stopped(EmailSequenceStopReasonEnum::Removed)->create();

    actingAs($user)
        ->get(route('sequences.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sequences/index')
            ->has('sequences', 2)
            ->where('sequences.0.name', 'A draft')
            ->where('sequences.0.status', 'draft')
            ->where('sequences.0.status_label', 'Draft')
            ->where('sequences.0.segment_name', null)
            ->where('sequences.0.steps', 0)
            ->where('sequences.0.people', ['total' => 0, 'active' => 0, 'finished' => 0, 'stopped' => 0])
            ->where('sequences.1.id', $welcome->id)
            ->where('sequences.1.status', 'active')
            ->where('sequences.1.status_label', 'On')
            ->where('sequences.1.segment_name', 'New leads')
            ->where('sequences.1.steps', 2)
            ->where('sequences.1.people', ['total' => 4, 'active' => 2, 'finished' => 1, 'stopped' => 1])
            ->where('enabled', true)
            ->where('can.manage', true),
        );
});

it('shows a member the sequences but lets them start none', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->get(route('sequences.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('sequences', 1)->where('can.manage', false));
});

it('says when marketing emails are turned off', function (): void {
    config(['marketing.broadcasts.enabled' => false]);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('sequences.index'))
        ->assertInertia(fn (Assert $page) => $page->where('enabled', false));
});

it('requires authentication', function (): void {
    get(route('sequences.index'))->assertRedirect(route('login'));
});
