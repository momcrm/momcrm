<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceEloquentModel;
use App\Choice\ChoiceListEnum;
use App\Comment\CommentEloquentModel;
use App\Lead\LeadEloquentModel;
use App\LeadForm\LeadFormEloquentModel;
use App\LeadForm\Notifications\WebFormLeadNotification;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

it("makes a lead from the form, from the web form source, for the form's owner, with the message as its first comment", function (): void {
    Notification::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $form = LeadFormEloquentModel::factory()->create([
        'team_id' => $teamId,
        'owner_id' => $owner->id,
        'fields' => ['first_name' => true, 'last_name' => false, 'email' => true, 'phone' => false, 'organization' => false, 'website' => false, 'message' => false],
    ]);

    post(route('lead-forms.submit', $form->token), [
        'first_name' => ' Ada ',
        'last_name' => 'Byrne',
        'email' => 'ada@example.com',
        'phone' => '',
        'organization' => 'Byrne & Co',
        'website' => 'byrne.example',
        'message' => 'Can we talk about a new site?',
        'job_title' => 'Not asked for',
    ])->assertRedirect(route('lead-forms.thanks', $form->token));

    $lead = LeadEloquentModel::query()->sole();

    expect($lead->only(['team_id', 'first_name', 'last_name', 'email', 'phone', 'organization', 'website', 'job_title', 'owner_id', 'source_id', 'status_id']))->toEqual([
        'team_id' => $teamId,
        'first_name' => 'Ada',
        'last_name' => 'Byrne',
        'email' => 'ada@example.com',
        'phone' => null,
        'organization' => 'Byrne & Co',
        'website' => 'https://byrne.example',
        'job_title' => null,
        'owner_id' => $owner->id,
        'source_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Web form')->getId()->toString(),
        'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'New')->getId()->toString(),
    ])->and(CommentEloquentModel::query()->sole()->only(['lead_id', 'user_id', 'body', 'sender_name', 'sender_email']))->toEqual([
        'lead_id' => $lead->id,
        'user_id' => null,
        'body' => 'Can we talk about a new site?',
        'sender_name' => 'Ada Byrne',
        'sender_email' => 'ada@example.com',
    ]);

    expect(ActivityEloquentModel::query()->where('subject_id', $lead->id)->orderBy('id')->get()->map(fn (ActivityEloquentModel $activity): array => [$activity->type, $activity->user_id, $activity->details['actor_name'] ?? null])->all())->toEqual([
        ['lead_created', null, 'Ada Byrne'],
        ['lead_commented', null, 'Ada Byrne'],
    ]);

    Notification::assertSentTo($owner, WebFormLeadNotification::class, function (WebFormLeadNotification $notification) use ($owner, $lead): bool {
        $payload = $notification->toArray($owner);

        return $payload['subject_id'] === $lead->id
            && $payload['message'] === 'new lead from the web form'
            && $payload['excerpt'] === 'Can we talk about a new site?';
    });
    Notification::assertSentTimes(WebFormLeadNotification::class, 1);
});

it('keeps only the fields the form asks for', function (): void {
    $form = LeadFormEloquentModel::factory()->create(['fields' => ['first_name' => true]]);

    post(route('lead-forms.submit', $form->token), ['first_name' => 'Ada', 'email' => 'ada@example.com', 'message' => 'Hello'])->assertSessionHasNoErrors();

    expect(LeadEloquentModel::query()->sole()->email)->toBeNull()
        ->and(CommentEloquentModel::query()->count())->toBe(0);
});

it("tells the team's owners and admins when the form has no owner, or its owner left the team", function (bool $hasLeaver): void {
    Notification::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Admin)->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $leaver = UserEloquentModel::factory()->withPersonalTeam()->create();
    $form = LeadFormEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'owner_id' => $hasLeaver ? $leaver->id : null]);

    post(route('lead-forms.submit', $form->token), ['first_name' => 'Ada', 'email' => 'ada@example.com'])->assertSessionHasNoErrors();

    expect(LeadEloquentModel::query()->sole()->owner_id)->toBeNull();
    Notification::assertSentTo([$owner, $admin], WebFormLeadNotification::class);
    Notification::assertNotSentTo([$member, $leaver], WebFormLeadNotification::class);
})->with(['no owner' => [false], 'an owner who left' => [true]]);

it('leaves the source empty once the team archived "Web form"', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    ChoiceEloquentModel::query()->whereKey(FindChoice::byNameForTeam($user->current_team_id, ChoiceListEnum::LeadSource, 'Web form')->getId()->toString())->update(['archived_at' => now()]);
    $form = LeadFormEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    post(route('lead-forms.submit', $form->token), ['first_name' => 'Ada', 'email' => 'ada@example.com'])->assertSessionHasNoErrors();

    expect(LeadEloquentModel::query()->sole()->source_id)->toBeNull();
});

it('checks the fields, and sends someone back to the form with what was wrong', function (array $fields, array $sent, string $field, string $message): void {
    $form = LeadFormEloquentModel::factory()->create(['fields' => $fields]);

    post(route('lead-forms.submit', $form->token), $sent)
        ->assertRedirect(route('lead-forms.show', $form->token))
        ->assertSessionHasErrors([$field => $message]);

    expect(LeadEloquentModel::query()->count())->toBe(0);
})->with([
    'a required field left empty' => [['first_name' => true, 'email' => true], ['first_name' => 'Ada', 'email' => ' '], 'email', 'The email field is required.'],
    'an email that is not one' => [['first_name' => true, 'email' => false], ['first_name' => 'Ada', 'email' => 'ada'], 'email', 'The email field must be a valid email address.'],
    'no name or organisation' => [['first_name' => false, 'organization' => false], ['first_name' => ''], 'first_name', 'Give your name or your organisation.'],
    'no organisation when it names the lead' => [['organization' => false, 'email' => true], ['email' => 'ada@example.com'], 'organization', 'The organisation field is required.'],
    'a message too long' => [['first_name' => true, 'message' => false], ['first_name' => 'Ada', 'message' => str_repeat('a', 5001)], 'message', 'The message field must not be greater than 5000 characters.'],
]);

it('thanks a bot that fills in the hidden field, and keeps nothing', function (): void {
    $form = LeadFormEloquentModel::factory()->create();

    post(route('lead-forms.submit', $form->token), ['first_name' => 'Bot', 'email' => 'bot@example.com', 'fax' => 'spam'])
        ->assertRedirect(route('lead-forms.thanks', $form->token));

    expect(LeadEloquentModel::query()->count())->toBe(0);
});

it('takes JSON from a team\'s own website, answering with the thank you or what was wrong', function (): void {
    $form = LeadFormEloquentModel::factory()->create(['thank_you_message' => 'Talk soon.']);

    postJson(route('lead-forms.submit', $form->token), ['first_name' => 'Ada', 'email' => 'ada@example.com'])
        ->assertCreated()
        ->assertExactJson(['message' => 'Talk soon.']);

    postJson(route('lead-forms.submit', $form->token), ['first_name' => 'Ada'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'The email field is required.']);

    expect(LeadEloquentModel::query()->count())->toBe(1);
});

it('takes only a few enquiries a minute from one address', function (): void {
    $form = LeadFormEloquentModel::factory()->create();

    foreach (range(1, 5) as $count) {
        postJson(route('lead-forms.submit', $form->token), ['first_name' => "Ada {$count}", 'email' => 'ada@example.com'])->assertCreated();
    }

    postJson(route('lead-forms.submit', $form->token), ['first_name' => 'Ada 6', 'email' => 'ada@example.com'])->assertTooManyRequests();

    expect(LeadEloquentModel::query()->count())->toBe(5);
});

it('returns not found for a form that is off', function (): void {
    $form = LeadFormEloquentModel::factory()->disabled()->create();

    post(route('lead-forms.submit', $form->token), ['first_name' => 'Ada', 'email' => 'ada@example.com'])->assertNotFound();

    expect(LeadEloquentModel::query()->count())->toBe(0);
});
