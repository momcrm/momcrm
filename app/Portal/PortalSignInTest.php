<?php

declare(strict_types=1);

use App\Auth\AuthSession;
use App\Comment\Notifications\TicketReplyInPortalNotification;
use App\Contact\ContactEloquentModel;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\Notifications\EmailCodeNotification;
use App\Portal\PortalSession;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withSession;

/**
 * Who the code last emailed to the address came from: the sender's name, or
 * null for MomCRM itself.
 */
function codeSenderFor(string $email): ?string
{
    $sender = null;
    Notification::assertSentOnDemand(EmailCodeNotification::class, function (EmailCodeNotification $notification, array $channels, object $notifiable) use ($email, &$sender): bool {
        $sender = $notification->teamName;

        return $notifiable->routes['mail'] === $email;
    });

    return $sender;
}

function portalTeam(ContactEloquentModel $contact, string $name): TeamEloquentModel
{
    $team = TeamEloquentModel::query()->findOrFail($contact->team_id);
    $team->update(['name' => $name, 'logo_path' => "team-logos/{$team->id}/one.png"]);

    return $team;
}

beforeEach(fn () => Notification::fake());

it("carries a team's name and logo from its link through to the code page", function (): void {
    $team = portalTeam(portalContact(), 'Acme Support');

    get(route('login', ['portal' => $team->id]))->assertInertia(fn (Assert $page) => $page
        ->component('auth/continue')
        ->where('signInBrand.id', $team->id)
        ->where('signInBrand.name', 'Acme Support')
        ->where('signInBrand.logoUrl', route('team-logos.show', ['team' => $team->id, 'v' => 'one'])));

    post(route('auth.code.send'), ['email' => 'mark@coastal.test'])->assertRedirectToRoute('auth.code');

    get(route('auth.code'))->assertInertia(fn (Assert $page) => $page
        ->component('auth/code')
        ->where('signInBrand.name', 'Acme Support'));
    expect(codeSenderFor('mark@coastal.test'))->toBe('Acme Support');
});

it("shows MomCRM's own page without a link to a team, and forgets the last one", function (mixed $portal): void {
    $team = portalTeam(portalContact(), 'Acme Support');

    withSession([PortalSession::SIGNING_IN_TO => $team->id])
        ->get(route('login', ['portal' => $portal]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('signInBrand', null))
        ->assertSessionMissing(PortalSession::SIGNING_IN_TO);
})->with([
    'no team' => [null],
    'not an id' => ['acme'],
    'a list' => [['acme']],
    'no such team' => [fn () => (string) Str::uuid()],
]);

it('keeps the sign-up page as it is', function (): void {
    get(route('signup', ['portal' => portalContact()->team_id]))
        ->assertInertia(fn (Assert $page) => $page->where('signInBrand', null));
});

it('does not show whose customer an address is on the page, only in the email it gets', function (): void {
    portalTeam(portalContact(), 'Acme Support');

    get(route('login', ['email' => 'mark@coastal.test']))->assertInertia(fn (Assert $page) => $page->where('signInBrand', null));
    post(route('auth.code.send'), ['email' => 'mark@coastal.test'])->assertRedirectToRoute('auth.code');
    get(route('auth.code'))->assertInertia(fn (Assert $page) => $page->where('signInBrand', null));

    expect(codeSenderFor('mark@coastal.test'))->toBe('Acme Support');
});

it('sends the code from MomCRM when it is not clear where the address is going', function (Closure $also): void {
    $contact = portalContact();
    $team = portalTeam($contact, 'Acme Support');
    $also();

    post(route('auth.code.send'), ['email' => 'mark@coastal.test']);
    expect(codeSenderFor('mark@coastal.test'))->toBeNull();

    Notification::fake();
    withSession([PortalSession::SIGNING_IN_TO => $team->id])->post(route('auth.code.send'), ['email' => 'mark@coastal.test']);
    expect(codeSenderFor('mark@coastal.test'))->toBe('Acme Support');
})->with([
    'staff too' => [fn () => UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'mark@coastal.test'])],
    "another team's contact too" => [fn () => portalContact()],
]);

it("never sends a team's code to someone without access to its portal", function (array $attributes, string $email): void {
    $contact = portalContact($attributes);

    withSession([PortalSession::SIGNING_IN_TO => $contact->team_id])->post(route('auth.code.send'), ['email' => $email]);

    expect(codeSenderFor($email))->toBeNull();
})->with([
    'a stranger' => [[], 'stranger@example.test'],
    'a contact without portal access' => [['portal_access' => false], 'mark@coastal.test'],
]);

it("writes the team's code as the team", function (): void {
    $mail = new EmailCodeNotification('123456', EmailCodePurposeEnum::SignIn, 'Acme [x](https://evil.example)')->toMail(new stdClass);

    expect($mail->subject)->toBe('Your Acme [x](https://evil.example) code is 123456')
        ->and($mail->from[1])->toBe('Acme [x](https://evil.example)')
        ->and((string) $mail->render())->not->toContain('href="https://evil.example"')->not->toContain('in MomCRM');
});

it("brings a contact who signs out back to their team's sign-in page", function (): void {
    $contact = portalContact();

    actingAs($contact, 'portal')->post(route('logout'))->assertRedirect(route('login', ['portal' => $contact->team_id]));
});

it("signs a contact in from the team's page", function (): void {
    $contact = portalContact();
    EmailCodeEloquentModel::factory()->create(['email' => 'mark@coastal.test', 'code_hash' => VerifyEmailCode::hash('123456')]);

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'mark@coastal.test', PortalSession::SIGNING_IN_TO => $contact->team_id])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('home'));

    expect(auth('portal')->id())->toBe($contact->id);
});

it("takes a signed-out contact from a reply's email through their team's sign-in page to the ticket", function (): void {
    $contact = portalContact();
    portalTeam($contact, 'Acme Support');
    $ticket = portalTicket($contact, ['contact_id' => $contact->id]);
    EmailCodeEloquentModel::factory()->create(['email' => 'mark@coastal.test', 'code_hash' => VerifyEmailCode::hash('123456')]);
    $link = new TicketReplyInPortalNotification($ticket->id, 1, 'Printer jam', 'Acme Support', 'Sam', 'Done.', teamId: $contact->team_id)->toMail(new stdClass)->actionUrl;

    get($link)->assertRedirectToRoute('login', ['portal' => $contact->team_id]);
    get(route('login', ['portal' => $contact->team_id]))->assertInertia(fn (Assert $page) => $page->where('signInBrand.name', 'Acme Support'));

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'mark@coastal.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect($link);
    get($link)->assertOk()->assertInertia(fn (Assert $page) => $page->component('portal/tickets/show'));
});

it('links to the ticket alone in a reply queued before emails named the team', function (): void {
    $queued = unserialize(str_replace('s:6:"teamId";N;', '', preg_replace_callback(
        '/^(O:\d+:"[^"]+":)(\d+)/',
        fn (array $match): string => $match[1].((int) $match[2] - 1),
        serialize(new TicketReplyInPortalNotification('01a2c41b-fb92-7dba-9854-4bcd435d9bc8', 1, 'Printer jam', 'Acme', 'Sam', 'Done.')),
    )));

    expect($queued->toMail(new stdClass)->actionUrl)->toBe(route('tickets.show', '01a2c41b-fb92-7dba-9854-4bcd435d9bc8'));
});

it("sends a guest to the usual log-in page when the page's link names no team", function (mixed $portal): void {
    get(route('tickets.index', ['portal' => $portal]))->assertRedirect(route('login'));
    get(route('portal.assets.index', ['portal' => $portal]))->assertRedirect(route('login'));
})->with(['none' => [null], 'not an id' => ['acme'], 'a list' => [['acme']]]);
