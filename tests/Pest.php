<?php

use App\AiConnection\AiConnection;
use App\AiConnection\CurrentAiConnection;
use App\AuditLog\AuditLogEloquentModel;
use App\Auth\AuthSession;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Connector\Actions\FindConnector;
use App\Connector\Actions\GetConnectorAccessToken;
use App\Connector\ConnectorEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\EmailCode\EmailCodeRequester;
use App\EmailCode\Factories\EmailCodeFactory;
use App\Environment\EnvironmentFile;
use App\Mailbox\Actions\ResolveMailClient;
use App\Mailbox\Mailbox;
use App\Mailbox\MailboxEloquentModel;
use App\MailboxMessage\MailboxMessage;
use App\Release\Actions\CheckForUpdates;
use App\Release\InstalledVersion;
use App\TeamUser\TeamUserEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToWriteFile;
use Mom\Connectors\Mail\MailClient;
use Mom\Microsoft\MicrosoftMailClient;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

// Tests co-located with the code they cover, e.g. app/Team/Controllers/UpdateTeamControllerTest.php.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('../app');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * The session of someone who confirmed it's them a moment ago, for
 * withSession(). Revealing secrets and changing how an account signs in
 * need it.
 *
 * @return array<string, int>
 */
function confirmedIdentity(): array
{
    return [AuthSession::PASSWORD_CONFIRMED_AT => time()];
}

/**
 * The session of the browser the email code factory's codes were asked for
 * by. A code only works where it was asked for, so a test that types a
 * factory-made code starts with this session.
 *
 * @return array<string, string>
 */
function emailCodeBrowser(): array
{
    return [EmailCodeRequester::SESSION_KEY => EmailCodeFactory::BROWSER];
}

/**
 * How the email code factory's browser is named on a code, for a test that
 * asks for or checks one without a request.
 */
function emailCodeBrowserName(): string
{
    return EmailCodeRequester::named(EmailCodeFactory::BROWSER);
}

/**
 * Someone else in the user's current team, as a member, whose current team
 * it is too.
 *
 * @param  array<string, mixed>  $attributes
 */
function messagingTeammate(UserEloquentModel $user, array $attributes = []): UserEloquentModel
{
    $teammate = UserEloquentModel::factory()->create(['current_team_id' => $user->current_team_id, ...$attributes]);
    TeamUserEloquentModel::query()->create(['team_id' => $user->current_team_id, 'user_id' => $teammate->id, 'role' => 'member']);

    return $teammate;
}

/**
 * A contact with portal access at a customer named Coastal Logistics, in a
 * team of their own with the default access rules.
 *
 * @param  array<string, mixed>  $attributes
 */
function portalContact(array $attributes = []): ContactEloquentModel
{
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Coastal Logistics']);

    return ContactEloquentModel::factory()->withPortalAccess()->create([
        'team_id' => $owner->current_team_id,
        'customer_id' => $customer->id,
        'first_name' => 'Mark',
        'last_name' => 'Ellis',
        'email' => 'mark@coastal.test',
        ...$attributes,
    ]);
}

/**
 * A ticket at the portal contact's customer.
 *
 * @param  array<string, mixed>  $attributes
 */
function portalTicket(ContactEloquentModel $contact, array $attributes = []): TicketEloquentModel
{
    return TicketEloquentModel::factory()->create(['team_id' => $contact->team_id, 'customer_id' => $contact->customer_id, ...$attributes]);
}

/**
 * The audit log's rows for one record with the given event, oldest first.
 *
 * @return Collection<int, AuditLogEloquentModel>
 */
function auditedEvents(Model $record, string $event): Collection
{
    return AuditLogEloquentModel::query()
        ->where('auditable_type', $record->getMorphClass())
        ->where('auditable_id', $record->getKey())
        ->where('event', $event)
        ->orderBy('created_at')
        ->orderBy('id')
        ->get();
}

/**
 * The id of a team's ticket status by name, such as "Closed".
 */
function ticketStatusId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::TicketStatus, $name)->getId()->toString();
}

/**
 * Gives a mailbox's connector an access token that is still good, so reading
 * or sending through it does not first ask the service for one.
 */
function rememberMailboxToken(Mailbox|MailboxEloquentModel $mailbox, string $token = 'access-token'): void
{
    $connectorId = $mailbox instanceof Mailbox ? $mailbox->getConnectorId()->toString() : $mailbox->connector_id;

    GetConnectorAccessToken::remember(FindConnector::byId($connectorId), $token, 3600);
}

/**
 * An email as Microsoft Graph returns it, as the message we would store.
 *
 * @param  array<string, mixed>  $message
 */
function messageFromGraph(array $message): MailboxMessage
{
    return MailboxMessage::fromInboundMail(MicrosoftMailClient::toInboundMail($message));
}

/**
 * The mail client of a new mailbox whose connector already has a token.
 */
function mailClientWithToken(): MailClient
{
    $mailbox = MailboxEloquentModel::factory()->create();
    rememberMailboxToken($mailbox);

    return ResolveMailClient::forMailbox(Mailbox::fromEloquentModel($mailbox));
}

/**
 * An email as Microsoft Graph returns it when asked for its headers and a
 * plain-text body.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function graphMessage(array $overrides = []): array
{
    return [
        'id' => 'graph-1',
        'subject' => 'Printer offline',
        'from' => ['emailAddress' => ['name' => 'Sam Lee', 'address' => 'Sam@Acme.test']],
        'toRecipients' => [['emailAddress' => ['name' => 'Support', 'address' => 'Support@Helpdesk.test']]],
        'receivedDateTime' => '2026-11-18T01:15:00Z',
        'internetMessageId' => '<message-1@acme.test>',
        'isDraft' => false,
        'hasAttachments' => false,
        'body' => ['contentType' => 'text', 'content' => "The printer on level 2 is offline.\r\n"],
        'uniqueBody' => ['contentType' => 'text', 'content' => "The printer on level 2 is offline.\r\n"],
        'internetMessageHeaders' => [
            ['name' => 'Received', 'value' => 'from mail.acme.test'],
            ['name' => 'Message-ID', 'value' => '<message-1@acme.test>'],
        ],
        ...$overrides,
    ];
}

/**
 * An email as it travels between mail servers, which is how a mail service
 * that passes mail on hands one over: headers, the text, and a file named
 * log.txt when asked for one.
 *
 * @param  array<string, string>  $headers
 */
function emailSource(array $headers = [], string $text = 'The printer on level 2 is offline.', bool $withFile = false): string
{
    $headers = [
        'From' => 'Sam Lee <Sam@Acme.test>',
        'To' => 'Support <Support@Helpdesk.test>',
        'Subject' => 'Printer offline',
        'Message-ID' => '<message-1@acme.test>',
        'Date' => 'Wed, 18 Nov 2026 01:15:00 +0000',
        'MIME-Version' => '1.0',
        ...$headers,
        'Content-Type' => $withFile ? 'multipart/mixed; boundary="parts"' : 'text/plain; charset=utf-8',
    ];

    $lines = array_map(fn (string $name, string $value): string => "{$name}: {$value}", array_keys($headers), $headers);

    $body = $withFile
        ? implode("\r\n", [
            '--parts',
            'Content-Type: text/plain; charset=utf-8',
            '',
            $text,
            '--parts',
            'Content-Type: text/plain; name="log.txt"',
            'Content-Disposition: attachment; filename="log.txt"',
            'Content-Transfer-Encoding: base64',
            '',
            base64_encode('paper jam'),
            '--parts--',
        ])
        : $text;

    return implode("\r\n", $lines)."\r\n\r\n".$body."\r\n";
}

const CLOUDFLARE_API = 'api.cloudflare.com/client/v4';

/**
 * What Cloudflare answers when a request worked.
 *
 * @return array{success: true, errors: array{}, messages: array{}, result: mixed}
 */
function cloudflareResult(mixed $result): array
{
    return ['success' => true, 'errors' => [], 'messages' => [], 'result' => $result];
}

/**
 * What Cloudflare answers when it refuses a request.
 *
 * @return array{success: false, errors: list<array{code: int, message: string}>, result: null}
 */
function cloudflareRefusal(int $code, string $message): array
{
    return ['success' => false, 'errors' => [['code' => $code, 'message' => $message]], 'result' => null];
}

/**
 * A mailbox at support@helpdesk.test that goes through a Cloudflare account
 * connected with an API token.
 *
 * @param  array<string, mixed>  $attributes
 */
function cloudflareMailbox(array $attributes = []): Mailbox
{
    $connector = ConnectorEloquentModel::factory()->cloudflareToken()->create();

    return Mailbox::fromEloquentModel(MailboxEloquentModel::factory()->create([
        'team_id' => $connector->team_id,
        'connector_id' => $connector->id,
        'address' => 'support@helpdesk.test',
        'is_shared' => true,
        ...$attributes,
    ]));
}

/**
 * An EnvironmentFile over a throwaway `.env` with the given contents, bound in
 * the container so the environment pages edit it instead of the real one.
 */
function temporaryEnvironmentFile(string $contents, int $backupsKept = 20): EnvironmentFile
{
    $directory = sys_get_temp_dir().'/momcrm-environment-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($directory);
    file_put_contents($directory.'/.env', $contents);

    $file = new EnvironmentFile(path: $directory.'/.env', backupDirectory: $directory.'/backups', backupsKept: $backupsKept);
    app()->instance(EnvironmentFile::class, $file);

    return $file;
}

/**
 * A work schedule form: Monday to Friday 9 to 5 with a 30-minute break.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function officeHoursForm(array $overrides = []): array
{
    $day = ['starts_at' => '09:00', 'ends_at' => '17:00', 'break_minutes' => 30];

    return [
        'name' => 'Office hours',
        'grace_minutes' => 5,
        'days' => ['mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $day, 'sat' => null, 'sun' => null],
        ...$overrides,
    ];
}

/**
 * An owner and a member of the owner's team who works in Perth (UTC+8).
 *
 * @return array{0: UserEloquentModel, 1: UserEloquentModel}
 */
function ownerAndPerthMember(): array
{
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create(['timezone' => 'Australia/Perth']);

    return [$owner, $member];
}

/**
 * What reloads a page's live prop, one "channel event" line per listener,
 * channel names prefixed as Echo subscribes to them.
 *
 * @return list<string>
 */
function liveListeners(TestResponse $response, string $prop): array
{
    /** @var array{liveProps?: array<string, array{listeners: list<array{channel: array{name: string, type: string}, events: list<string>}>}>} $page */
    $page = $response->viewData('page');

    return collect($page['liveProps'][$prop]['listeners'] ?? [])
        ->flatMap(fn (array $listener): array => array_map(
            fn (string $event): string => ($listener['channel']['type'] === 'private' ? 'private-' : '').$listener['channel']['name'].' '.$event,
            $listener['events'],
        ))
        ->values()
        ->all();
}

/**
 * Makes this copy of MomCRM the given release, through a changelog of its
 * own. Null leaves the changelog with no release yet.
 */
function installedVersion(?string $version): void
{
    $path = sys_get_temp_dir().'/momcrm-changelog-'.bin2hex(random_bytes(4)).'.md';
    file_put_contents($path, "# Changelog\n\n## [Unreleased]\n\n".($version === null ? '' : "## [{$version}] - 2026-12-03\n"));

    app()->instance(InstalledVersion::class, new InstalledVersion($path));
}

/**
 * The GitHub API endpoint the update check asks for the newest release.
 */
const LATEST_RELEASE_URL = 'https://api.github.com/repos/momcrm/momcrm/releases/latest';

/**
 * Has GitHub answer the update check with this release, and runs the check.
 */
function latestRelease(string $version): void
{
    Http::fake([LATEST_RELEASE_URL => Http::response([
        'tag_name' => "v{$version}",
        'html_url' => "https://github.com/momcrm/momcrm/releases/tag/v{$version}",
    ])]);

    CheckForUpdates::run();
}

/**
 * Makes the files disk an empty folder that stores the first $writesAllowed
 * files and refuses the rest, as a full or unreachable disk would. Like the
 * real disks, it answers a refused write with false rather than throwing.
 */
function filesDiskRefusingWritesAfter(int $writesAllowed): FilesystemAdapter
{
    $root = storage_path('framework/testing/disks/refusing');
    File::deleteDirectory($root);

    Storage::extend('refusing', function () use ($root, $writesAllowed): FilesystemAdapter {
        $adapter = new class($root, $writesAllowed) extends LocalFilesystemAdapter
        {
            public function __construct(string $root, private int $writesAllowed)
            {
                parent::__construct($root);
            }

            public function writeStream(string $path, $contents, Config $config): void
            {
                if ($this->writesAllowed-- <= 0) {
                    throw UnableToWriteFile::atLocation($path, 'The disk is full.');
                }

                parent::writeStream($path, $contents, $config);
            }

            public function write(string $path, string $contents, Config $config): void
            {
                if ($this->writesAllowed-- <= 0) {
                    throw UnableToWriteFile::atLocation($path, 'The disk is full.');
                }

                parent::write($path, $contents, $config);
            }
        };

        return new FilesystemAdapter(new Filesystem($adapter), $adapter, ['throw' => false]);
    });

    config([
        'filesystems.disks.refusing' => ['driver' => 'refusing'],
        'filesystems.default' => 'refusing',
    ]);

    return Storage::disk('refusing');
}

/**
 * Railway's answer to the projectToken query, for an environment running
 * these services.
 *
 * @param  array<string, ?string>  $images  Each service's image, by name.
 * @return array<string, mixed>
 */
function railwayEnvironment(array $images, string $environmentId = 'env-1'): array
{
    $edges = [];

    foreach (array_keys($images) as $index => $name) {
        $edges[] = ['node' => ['serviceId' => "service-{$index}", 'serviceName' => $name, 'source' => $images[$name] === null ? null : ['image' => $images[$name]]]];
    }

    return ['data' => ['projectToken' => [
        'project' => ['name' => 'momcrm'],
        'environment' => ['id' => $environmentId, 'name' => 'production', 'serviceInstances' => ['edges' => $edges]],
    ]]];
}

/**
 * Registers an AI app and asks for it to be let in, as the app itself would,
 * up to the page that asks the person.
 *
 * @return array{client_id: string, redirect_uri: string, verifier: string, query: array<string, string>}
 */
function aiAppAsksToConnect(string $name = 'Claude', string $redirectUri = 'https://claude.ai/api/mcp/auth_callback'): array
{
    $clientId = postJson('/oauth/register', ['client_name' => $name, 'redirect_uris' => [$redirectUri]])
        ->assertCreated()
        ->json('client_id');
    $verifier = Str::random(64);

    return [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'verifier' => $verifier,
        'query' => [
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'scope' => 'mcp:use',
            'state' => 'the-apps-state',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ],
    ];
}

/**
 * Connects an AI app the way a person does, in their browser, and gives what
 * the app then signs in with.
 *
 * @param  array<string, mixed>  $answer
 * @return array{client_id: string, access_token: string, refresh_token: string}
 */
function connectAiApp(UserEloquentModel $user, array $answer = []): array
{
    $app = aiAppAsksToConnect();

    actingAs($user)->withSession(confirmedIdentity())->get(route('passport.authorizations.authorize', $app['query']))->assertOk();

    $location = post(route('passport.authorizations.approve'), [
        'auth_token' => session('authToken'),
        'team_id' => $user->current_team_id,
        ...$answer,
    ])->assertRedirect()->headers->get('Location');

    parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $returned);

    $tokens = post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $app['client_id'],
        'redirect_uri' => $app['redirect_uri'],
        'code_verifier' => $app['verifier'],
        'code' => $returned['code'],
    ])->assertOk();

    return [
        'client_id' => $app['client_id'],
        'access_token' => $tokens->json('access_token'),
        'refresh_token' => $tokens->json('refresh_token'),
    ];
}

/**
 * Makes an AI app that was let make changes the one asking, for a test that
 * calls a tool of the MCP server directly.
 */
function letAiAppMakeChanges(): void
{
    CurrentAiConnection::set(request(), AiConnection::new()->setCanWrite(true));
}

/**
 * Calls one of the MCP server's tools over HTTP, as a connected AI app does:
 * with its token and nothing of the browser's.
 *
 * @param  array<string, mixed>  $arguments
 * @return TestResponse<Response>
 */
function callAiTool(string $accessToken, string $tool, array $arguments = []): TestResponse
{
    Auth::forgetGuards();
    Auth::shouldUse('web');

    return postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => $tool, 'arguments' => (object) $arguments],
    ], ['Authorization' => "Bearer {$accessToken}", 'Accept' => 'application/json, text/event-stream']);
}
