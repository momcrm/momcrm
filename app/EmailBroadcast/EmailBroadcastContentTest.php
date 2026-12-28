<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastContent;
use App\Team\Team;
use App\Team\TeamEloquentModel;

it('puts a person\'s details in the merge fields', function (string $text, string $merged): void {
    $person = ['email' => 'ada@acme.test', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'company' => 'Acme'];

    expect(EmailBroadcastContent::merge($text, $person, false))->toBe($merged);
})->with([
    'each field' => ['{{first_name}} {{last_name}} / {{name}} / {{company}} / {{email}}', 'Ada Lovelace / Ada Lovelace / Acme / ada@acme.test'],
    'with spaces' => ['Hi {{ first_name }}', 'Hi Ada'],
    'a fallback that is not needed' => ['Hi {{first_name|there}}', 'Hi Ada'],
    'a field that is not ours' => ['Use {{coupon}} and {{ FIRST_NAME }}', 'Use {{coupon}} and {{ FIRST_NAME }}'],
]);

it('says what a merge field falls back to for someone without the detail', function (string $text, string $merged): void {
    $person = ['email' => 'info@acme.test', 'first_name' => ' ', 'last_name' => null, 'company' => null];

    expect(EmailBroadcastContent::merge($text, $person, false))->toBe($merged);
})->with([
    'a fallback' => ['Hi {{first_name|there}},', 'Hi there,'],
    'a fallback with spaces' => ['Hi {{ name | friend of ours }}', 'Hi friend of ours'],
    'none' => ['Hi {{first_name}} at {{company}}', 'Hi  at '],
]);

it('keeps a detail from adding Markdown of its own to the body', function (): void {
    $person = ['email' => 'ada@acme.test', 'first_name' => '[Ada](https://evil.test)', 'last_name' => '**L** <b>', 'company' => '# Acme'];

    expect(EmailBroadcastContent::merge('{{first_name}} {{last_name}}', $person, true))->toBe('\[Ada\](https://evil.test) \*\*L\*\* \<b\>')
        ->and(EmailBroadcastContent::merge('{{company}}', $person, true))->toBe('\# Acme');
});

it('makes the email one person gets', function (): void {
    $team = Team::fromEloquentModel(TeamEloquentModel::factory()->create(['name' => 'Bright & Spark', 'billing_address' => "1 High St\nPerth WA"]));
    $broadcast = EmailBroadcast::new()
        ->setSubject('News for {{company|you}}')
        ->setBody("## Hello {{first_name}}\n\nSee [the offer](https://example.com/offer) or <b onclick=\"x()\">this</b>.\n\n- one\n- two");
    $person = ['email' => 'ada@acme.test', 'first_name' => 'Ada', 'last_name' => null, 'company' => null];

    $email = EmailBroadcastContent::for($broadcast, $team, $person, 'https://crm.test/email-preferences/abc', str_repeat('a', 40));

    expect($email->subject)->toBe('News for you')
        ->and($email->html)
        ->toContain('Bright &amp; Spark')
        ->toContain('Hello Ada</h2>')
        ->toContain('<li')
        ->toContain('&lt;b onclick=')
        ->not->toContain('<b onclick')
        // Links go by way of the app, except the one that unsubscribes.
        ->toContain('/e/c/'.str_repeat('a', 40).'?u='.urlencode('https://example.com/offer'))
        ->not->toContain('href="https://example.com/offer"')
        ->toContain('href="https://crm.test/email-preferences/abc"')
        ->toContain('/e/o/'.str_repeat('a', 40))
        ->toContain('1 High St, Perth WA')
        ->and($email->text)
        ->toContain('Bright & Spark')
        ->toContain('## Hello Ada')
        ->toContain('[the offer](https://example.com/offer)')
        ->toContain('Unsubscribe: https://crm.test/email-preferences/abc')
        ->toContain('1 High St, Perth WA')
        ->not->toContain('/e/c/');
});

it('tracks nothing without a recipient to track', function (): void {
    $team = Team::fromEloquentModel(TeamEloquentModel::factory()->create());
    $broadcast = EmailBroadcast::new()->setSubject('News')->setBody('See [the offer](https://example.com/offer).');

    $email = EmailBroadcastContent::for($broadcast, $team, EmailBroadcastContent::samplePerson('ada@crm.test'), 'https://crm.test/broadcasts/1');

    expect($email->html)->toContain('href="https://example.com/offer"')->not->toContain('/e/o/')->not->toContain('/e/c/');
});

it("shows the team's logo in the email", function (): void {
    $team = TeamEloquentModel::factory()->create();
    $team->update(['logo_path' => "team-logos/{$team->id}/one.png"]);

    $email = EmailBroadcastContent::of('News', 'Hello', Team::fromEloquentModel($team), EmailBroadcastContent::samplePerson('ada@acme.test'), 'https://crm.test/email-preferences/abc');

    expect($email->html)->toContain('src="'.route('team-logos.show', ['team' => $team->id, 'v' => 'one']).'"');
});
