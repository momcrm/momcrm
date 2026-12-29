<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shows a draft to be written, with the segments it could go to', function (): void {
    config(['mail.from.address' => 'hello@crm.test']);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Newsletter']);
    SegmentEloquentModel::factory()->create(['name' => 'Another team']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'ada@acme.test']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => null]);
    $broadcast = EmailBroadcastEloquentModel::factory()->to($segment)->create(['subject' => 'January news', 'body' => 'Hi {{first_name}}', 'reply_to' => 'sales@acme.test']);

    actingAs($user)
        ->get(route('broadcasts.show', $broadcast))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('broadcasts/show')
            ->where('broadcast.id', $broadcast->id)
            ->where('broadcast.subject', 'January news')
            ->where('broadcast.body', 'Hi {{first_name}}')
            ->where('broadcast.reply_to', 'sales@acme.test')
            ->where('broadcast.segment_id', $segment->id)
            ->where('broadcast.segment_name', 'Newsletter')
            ->where('broadcast.status', 'draft')
            ->where('segments', [['id' => $segment->id, 'name' => 'Newsletter', 'target_label' => 'Leads', 'emailable' => 1]])
            ->where('recipients', null)
            ->where('mergeFields', ['first_name', 'last_name', 'name', 'company', 'email'])
            ->where('fromAddress', 'hello@crm.test')
            ->where('enabled', true)
            ->where('can.manage', true),
        );
});

it('shows how a broadcast went and who it went to, by address', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $user->current_team_id]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create(['email' => 'zoe@acme.test', 'first_name' => 'Zoe', 'last_name' => 'Quinn', 'company' => 'Acme', 'record_type' => 'lead', 'record_id' => $lead->id, 'opened_at' => now(), 'opens' => 3]);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['email' => 'ada@acme.test', 'status' => 'failed', 'error' => 'The mail server did not take this email.']);

    actingAs($user)
        ->get(route('broadcasts.show', $broadcast))
        ->assertInertia(fn (Assert $page) => $page
            ->where('broadcast.stats', ['recipients' => 2, 'sent' => 1, 'failed' => 1, 'skipped' => 0, 'opened' => 1, 'clicked' => 0, 'bounced' => 0, 'complained' => 0])
            ->where('segments', [])
            ->where('recipientStatus', null)
            ->has('recipients.data', 2)
            ->where('recipients.data.0.email', 'ada@acme.test')
            ->where('recipients.data.0.status', 'failed')
            ->where('recipients.data.0.status_label', 'Not sent')
            ->where('recipients.data.0.error', 'The mail server did not take this email.')
            ->where('recipients.data.1.email', 'zoe@acme.test')
            ->where('recipients.data.1.name', 'Zoe Quinn')
            ->where('recipients.data.1.company', 'Acme')
            ->where('recipients.data.1.record_type', 'lead')
            ->where('recipients.data.1.record_id', $lead->id)
            ->where('recipients.data.1.opens', 3)
            ->missing('recipients.data.1.token'),
        );
});

it('narrows the recipients to a status', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $user->current_team_id]);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create();
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['email' => 'ada@acme.test', 'status' => 'skipped']);

    actingAs($user)
        ->get(route('broadcasts.show', [$broadcast, 'status' => 'skipped']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('recipientStatus', 'skipped')
            ->has('recipients.data', 1)
            ->where('recipients.data.0.email', 'ada@acme.test'),
        );
});

it('shows which emails bounced or were reported as spam, and narrows to them', function (): void {
    config(['marketing.ses.configuration_set' => 'marketing', 'marketing.ses.topic_arn' => 'arn:aws:sns:us-east-1:123456789012:marketing']);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $user->current_team_id]);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create();
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create(['email' => 'gone@acme.test', 'feedback' => 'bounced']);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create(['feedback' => 'complained']);

    actingAs($user)
        ->get(route('broadcasts.show', [$broadcast, 'status' => 'bounced']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reportsFeedback', true)
            ->where('broadcast.stats', ['recipients' => 3, 'sent' => 3, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 1, 'complained' => 1])
            ->where('recipientStatus', 'bounced')
            ->has('recipients.data', 1)
            ->where('recipients.data.0.email', 'gone@acme.test')
            ->where('recipients.data.0.feedback', ['value' => 'bounced', 'label' => 'Bounced', 'explanation' => 'Their mail server turned it away for good.']),
        );
});

it('lets a member read a broadcast without managing it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->get(route('broadcasts.show', $broadcast))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('can.manage', false));
});

it("does not show another team's broadcast", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('broadcasts.show', EmailBroadcastEloquentModel::factory()->create()))
        ->assertNotFound();
});

it('requires authentication', function (): void {
    get(route('broadcasts.show', EmailBroadcastEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
