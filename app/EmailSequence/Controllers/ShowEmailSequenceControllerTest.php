<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepConditionEnum;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shows a sequence with its emails in order, how each has gone, and its people', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    config(['mail.from.address' => 'hello@crm.test']);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'New leads']);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@acme.test']);
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create(['name' => 'Welcome', 'reply_to' => 'sales@acme.test']);
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1, 2880)->create(['subject' => 'Second']);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create(['subject' => 'First', 'body' => 'Hi {{first_name}}']);
    $ada = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'ada@acme.test', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'company' => 'Acme', 'record_type' => 'lead', 'record_id' => $lead->id, 'position' => 1, 'next_send_at' => '2026-12-26 09:00:00']);
    $zoe = EmailSequenceMemberEloquentModel::factory()->of($sequence)->stopped(EmailSequenceStopReasonEnum::Removed)->create(['email' => 'zoe@acme.test', 'position' => 1]);
    EmailSequenceSendEloquentModel::factory()->of($first, $ada)->create(['opened_at' => now(), 'opens' => 2, 'clicked_at' => now(), 'clicks' => 1]);
    EmailSequenceSendEloquentModel::factory()->of($first, $zoe)->create(['status' => 'failed', 'sent_at' => null]);

    actingAs($user)
        ->get(route('sequences.show', $sequence))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sequences/show')
            ->where('sequence.id', $sequence->id)
            ->where('sequence.name', 'Welcome')
            ->where('sequence.status', 'active')
            ->where('sequence.reply_to', 'sales@acme.test')
            ->where('sequence.segment_id', $segment->id)
            ->where('sequence.segment_name', 'New leads')
            ->where('sequence.people', ['total' => 2, 'active' => 1, 'finished' => 0, 'stopped' => 1])
            ->has('sequence.steps', 2)
            ->where('sequence.steps.0', ['id' => $first->id, 'delay_minutes' => 0, 'subject' => 'First', 'body' => 'Hi {{first_name}}', 'condition' => null, 'condition_step_id' => null, 'condition_score' => null, 'stats' => ['sent' => 1, 'failed' => 1, 'skipped' => 0, 'opened' => 1, 'clicked' => 1, 'bounced' => 0, 'complained' => 0], 'has_gone' => true])
            ->where('sequence.steps.1.id', $second->id)
            ->where('sequence.steps.1.delay_minutes', 2880)
            ->where('sequence.steps.1.stats', ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 0, 'complained' => 0])
            ->where('sequence.steps.1.has_gone', false)
            ->where('segments', [['id' => $segment->id, 'name' => 'New leads', 'target_label' => 'Leads', 'emailable' => 1]])
            ->where('memberStatus', null)
            ->has('members.data', 2)
            ->where('members.data.0.email', 'ada@acme.test')
            ->where('members.data.0.name', 'Ada Lovelace')
            ->where('members.data.0.company', 'Acme')
            ->where('members.data.0.record_type', 'lead')
            ->where('members.data.0.record_id', $lead->id)
            ->where('members.data.0.status', 'active')
            ->where('members.data.0.status_label', 'Going')
            ->where('members.data.0.stop_reason', null)
            ->where('members.data.0.emails_had', 1)
            ->where('members.data.0.next_send_at', '2026-12-26T09:00:00+00:00')
            ->where('members.data.1.email', 'zoe@acme.test')
            ->where('members.data.1.status', 'stopped')
            ->where('members.data.1.stop_reason', 'Taken out by your team')
            ->where('members.data.1.next_send_at', null)
            ->where('mergeFields', ['first_name', 'last_name', 'name', 'company', 'email'])
            ->where('fromAddress', 'hello@crm.test')
            ->where('checkEvery', 10)
            ->where('enabled', true)
            ->where('can.manage', true),
        );
});

it('narrows the people to a status', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->finished()->create(['email' => 'done@acme.test']);

    actingAs($user)
        ->get(route('sequences.show', [$sequence, 'status' => 'finished']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('memberStatus', 'finished')
            ->has('members.data', 1)
            ->where('members.data.0.email', 'done@acme.test'),
        );
});

it('lets a member read a sequence without managing it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->get(route('sequences.show', $sequence))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('can.manage', false));
});

it("does not show another team's sequence", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('sequences.show', EmailSequenceEloquentModel::factory()->create()))
        ->assertNotFound();
});

it('requires authentication', function (): void {
    get(route('sequences.show', EmailSequenceEloquentModel::factory()->create()))->assertRedirect(route('login'));
});

it('says who each email is for and how many passed it by', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->onlyIf(EmailSequenceStepConditionEnum::NotOpened, $first)->create();
    EmailSequenceStepEloquentModel::factory()->of($sequence, 2)->onlyIf(EmailSequenceStepConditionEnum::ScoreAtLeast, score: 10)->create();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 2]);
    EmailSequenceSendEloquentModel::factory()->of($first, $member)->create();
    EmailSequenceSendEloquentModel::factory()->of($second, $member)->create(['status' => 'skipped', 'sent_at' => null]);

    actingAs($user)
        ->get(route('sequences.show', $sequence))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sequence.steps.1.condition', 'not_opened')
            ->where('sequence.steps.1.condition_step_id', $first->id)
            ->where('sequence.steps.1.condition_score', null)
            ->where('sequence.steps.1.stats', ['sent' => 0, 'failed' => 0, 'skipped' => 1, 'opened' => 0, 'clicked' => 0, 'bounced' => 0, 'complained' => 0])
            ->where('sequence.steps.1.has_gone', true)
            ->where('sequence.steps.2.condition', 'score_at_least')
            ->where('sequence.steps.2.condition_step_id', null)
            ->where('sequence.steps.2.condition_score', 10)
            ->where('sequence.steps.2.has_gone', false),
        );
});

it('shows whose emails bounced or were reported as spam, and which email it was', function (): void {
    config(['marketing.ses.configuration_set' => 'marketing', 'marketing.ses.topic_arn' => 'arn:aws:sns:us-east-1:123456789012:marketing']);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->create();
    [$ada, $ben, $cleo] = array_map(
        fn (string $name) => EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => "{$name}@acme.test", 'position' => 2]),
        ['ada', 'ben', 'cleo'],
    );
    EmailSequenceSendEloquentModel::factory()->of($first, $ada)->create();
    EmailSequenceSendEloquentModel::factory()->of($first, $ben)->create();
    EmailSequenceSendEloquentModel::factory()->of($second, $ben)->create(['feedback' => 'bounced']);
    EmailSequenceSendEloquentModel::factory()->of($first, $cleo)->create(['feedback' => 'complained']);
    EmailSequenceSendEloquentModel::factory()->of($second, $cleo)->create(['feedback' => 'bounced']);

    actingAs($user)
        ->get(route('sequences.show', $sequence))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reportsFeedback', true)
            ->where('sequence.steps.0.stats', ['sent' => 3, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 0, 'complained' => 1])
            ->where('sequence.steps.1.stats', ['sent' => 2, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 2, 'complained' => 0])
            ->where('members.data.0.feedback', null)
            ->where('members.data.1.feedback', ['value' => 'bounced', 'label' => 'Bounced', 'explanation' => 'Their mail server turned it away for good.', 'email' => 2])
            ->where('members.data.2.feedback', ['value' => 'complained', 'label' => 'Reported as spam', 'explanation' => 'They marked this email as spam.', 'email' => 1]),
        );

    actingAs($user)
        ->get(route('sequences.show', [$sequence, 'status' => 'complained']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('memberStatus', 'complained')
            ->has('members.data', 1)
            ->where('members.data.0.email', 'cleo@acme.test'),
        );
});
