<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists the team's broadcasts, the newest first, with how each went", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Ada Byrne']);
    $teamId = (string) $user->current_team_id;
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Newsletter']);
    Date::setTestNow('2026-12-23 09:00:00');
    $sent = EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $teamId, 'subject' => 'December news', 'segment_name' => 'Old name', 'created_by' => $user->id]);
    Date::setTestNow('2026-12-24 09:00:00');
    EmailBroadcastEloquentModel::factory()->to($segment)->create(['subject' => 'January news']);
    EmailBroadcastEloquentModel::factory()->create(['subject' => 'Another team']);
    EmailBroadcastRecipientEloquentModel::factory()->of($sent)->sent()->create(['opened_at' => now(), 'opens' => 2, 'clicked_at' => now(), 'clicks' => 1]);
    EmailBroadcastRecipientEloquentModel::factory()->of($sent)->sent()->create(['opened_at' => now(), 'opens' => 1]);
    EmailBroadcastRecipientEloquentModel::factory()->of($sent)->sent()->create();
    EmailBroadcastRecipientEloquentModel::factory()->of($sent)->create(['status' => 'failed']);
    EmailBroadcastRecipientEloquentModel::factory()->of($sent)->create(['status' => 'skipped']);

    actingAs($user)
        ->get(route('broadcasts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('broadcasts/index')
            ->has('broadcasts', 2)
            ->where('broadcasts.0.subject', 'January news')
            ->where('broadcasts.0.status', 'draft')
            ->where('broadcasts.0.status_label', 'Draft')
            ->where('broadcasts.0.segment_name', 'Newsletter')
            ->where('broadcasts.0.created_by_name', null)
            ->where('broadcasts.0.stats', ['recipients' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 0, 'complained' => 0])
            ->where('broadcasts.1.id', $sent->id)
            ->where('broadcasts.1.status', 'sent')
            ->where('broadcasts.1.segment_name', 'Old name')
            ->where('broadcasts.1.created_by_name', 'Ada Byrne')
            ->where('broadcasts.1.stats', ['recipients' => 5, 'sent' => 3, 'failed' => 1, 'skipped' => 1, 'opened' => 2, 'clicked' => 1, 'bounced' => 0, 'complained' => 0])
            ->where('enabled', true)
            ->where('can.manage', true),
        );
});

it('shows a member the broadcasts but lets them start none', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    EmailBroadcastEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->get(route('broadcasts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('broadcasts', 1)->where('can.manage', false));
});

it('says when broadcasts are turned off', function (): void {
    config(['marketing.broadcasts.enabled' => false]);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('broadcasts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('enabled', false));
});

it('requires authentication', function (): void {
    get(route('broadcasts.index'))->assertRedirect(route('login'));
});
