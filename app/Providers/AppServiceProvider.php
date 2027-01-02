<?php

namespace App\Providers;

use App\Activity\Listeners\RecordAccountActivity;
use App\AiConnection\ConnectAiAppPage;
use App\AiConnection\SigningKeys;
use App\Article\Article;
use App\Article\ArticlePolicy;
use App\Asset\Asset;
use App\Asset\AssetPolicy;
use App\Attachment\Attachment;
use App\Attachment\AttachmentPolicy;
use App\BankTransaction\BankTransaction;
use App\BankTransaction\BankTransactionPolicy;
use App\Charge\Charge;
use App\Charge\ChargePolicy;
use App\Comment\Comment;
use App\Comment\CommentPolicy;
use App\Connector\ConnectorCapabilityEnum;
use App\Connector\Types\Cloudflare\CloudflareConnector;
use App\Connector\Types\Cloudflare\CloudflareSignIn;
use App\Connector\Types\Cloudflare\CloudflareTokenConnector;
use App\Connector\Types\Google\GoogleConnector;
use App\Connector\Types\Imap\ImapConnector;
use App\Connector\Types\Imap\MailServers;
use App\Connector\Types\Imap\WebklexMailServers;
use App\Contact\Contact;
use App\Contact\ContactPolicy;
use App\Contract\Contract;
use App\Contract\ContractPolicy;
use App\Customer\Customer;
use App\Customer\CustomerPolicy;
use App\Deal\Deal;
use App\Deal\DealPolicy;
use App\EmailBroadcast\Ses\SesMarketing;
use App\Environment\EnvironmentFile;
use App\Environment\EnvironmentPolicy;
use App\Environment\EnvironmentStore;
use App\Environment\EnvironmentVariables;
use App\Environment\HostEnvironment;
use App\Group\Group;
use App\Group\GroupPolicy;
use App\Inbox\InboxMail;
use App\Inbox\Listeners\AnnounceInboxNotification;
use App\Invoice\Invoice;
use App\Invoice\InvoicePolicy;
use App\Lead\Lead;
use App\Lead\LeadPolicy;
use App\Location\Location;
use App\Location\LocationPolicy;
use App\Milestone\Milestone;
use App\Milestone\MilestonePolicy;
use App\Passkey\FormRequests\PasskeyVerificationFormRequest;
use App\Passkey\PasskeyEloquentModel;
use App\Payment\Payment;
use App\Payment\PaymentPolicy;
use App\Portal\PortalContactUserProvider;
use App\Project\Project;
use App\Project\ProjectPolicy;
use App\Record\Record;
use App\Record\RecordPolicy;
use App\Secret\Secret;
use App\Secret\SecretPolicy;
use App\Service\Service;
use App\Service\ServicePolicy;
use App\Shared\Database\PostgresConnection;
use App\Shared\MorphMapKeyEnum;
use App\Shared\SettingsNavigation;
use App\Shared\Types;
use App\Team\BeforeTeamIsDeleted;
use App\Team\SuspendedTeamAction;
use App\Team\Team;
use App\Team\TeamPolicy;
use App\TeamInvitation\Listeners\AcceptPendingTeamInvitation;
use App\Ticket\Ticket;
use App\Ticket\TicketPolicy;
use App\User\Listeners\SendWelcomeNotification;
use App\User\Properties\IsPlatformAdmin;
use App\User\UserEloquentModel;
use Aws\SesV2\SesV2Client;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Closure;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Laravel\Horizon\Horizon;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Passkeys;
use Laravel\Passport\Passport;
use Laravel\Socialite\Socialite;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\ResourceServer;
use Mom\Connectors\Capability;
use Mom\Connectors\ConnectorRegistry;
use Mom\Microsoft\MicrosoftConnector;
use PDO;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\Provider as MicrosoftProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('pgsql', fn (PDO|Closure $pdo, string $database, string $prefix, array $config): PostgresConnection => new PostgresConnection($pdo, $database, $prefix, $config));
        $this->app->bind(PasskeyVerificationRequest::class, PasskeyVerificationFormRequest::class);
        $this->app->bind(MailServers::class, WebklexMailServers::class);
        $this->callAfterResolving(ConnectorRegistry::class, function (ConnectorRegistry $registry): void {
            $registry
                ->capability(...array_map(
                    fn (ConnectorCapabilityEnum $capability): Capability => new Capability($capability->value, $capability->label(), $capability->contract()),
                    ConnectorCapabilityEnum::cases(),
                ))
                ->register(new MicrosoftConnector, new GoogleConnector, new CloudflareConnector, new CloudflareTokenConnector, new ImapConnector);
        });
        $this->app->singleton(SettingsNavigation::class);
        $this->app->singleton(SuspendedTeamAction::class);
        $this->app->singleton(BeforeTeamIsDeleted::class);
        $this->app->bind(SesV2Client::class, fn (): SesV2Client => new SesV2Client([
            'version' => 'latest',
            'region' => SesMarketing::region(),
            'credentials' => ['key' => config()->string('marketing.ses.key'), 'secret' => config()->string('marketing.ses.secret')],
            'http' => ['connect_timeout' => 3, 'timeout' => 5],
            'retries' => 1,
        ]));
        $this->app->bind(EnvironmentFile::class, fn (): EnvironmentFile => new EnvironmentFile(
            path: $this->app->environmentFilePath(),
            backupDirectory: storage_path('app/private/environment-backups'),
        ));
        // routes/ai.php has the few routes AI apps need, and the rest are off.
        Passport::ignoreRoutes();
        Passport::$deviceCodeGrantEnabled = false;
        $this->app->beforeResolving(AuthorizationServer::class, SigningKeys::load(...));
        $this->app->beforeResolving(ResourceServer::class, SigningKeys::load(...));
        $this->app->bind(EnvironmentStore::class, fn (): EnvironmentStore => HostEnvironment::store($this->app->make(EnvironmentFile::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePolicies();

        Passkeys::usePasskeyModel(PasskeyEloquentModel::class);

        Auth::provider('portal-contacts', fn (Application $app): PortalContactUserProvider => new PortalContactUserProvider($app->make(Hasher::class)));

        $this->configureMorphMap();
        $this->configureListeners();
        $this->configureMail();
        $this->configureErrorPages();
        $this->configureRateLimiting();
        $this->configureHorizon();
        $this->configureAiApps();
    }

    /**
     * How AI apps are let in, through Passport: for an hour at a time, which
     * the app renews by itself for as long as it is used every month.
     */
    protected function configureAiApps(): void
    {
        Passport::tokensExpireIn(CarbonInterval::hour());
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));

        Passport::authorizationView(ConnectAiAppPage::fromPassport(...));
    }

    /**
     * Horizon's dashboard, at /horizon, shows every job's data, which can
     * hold what customers wrote, so only platform admins open it, in every
     * environment.
     */
    protected function configureHorizon(): void
    {
        Horizon::auth(fn (Request $request): bool => $request->user() instanceof UserEloquentModel
            && $request->user()->getAttribute(IsPlatformAdmin::getDatabaseTableColumnName()) === true);
    }

    /**
     * A lead form takes a few enquiries a minute from one address, and only
     * so many an hour in all, so a bot can't flood a team with leads.
     *
     * An AI app asks many things to answer one question, so each person gets
     * plenty. Signing in is counted by address, and everyone who uses the
     * same AI service can come from the same few.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('lead-form', fn (Request $request): array => [
            Limit::perMinute(5)->by('lead-form-ip:'.$request->ip()),
            Limit::perHour(300)->by('lead-form:'.Types::string($request->route('token'))),
        ]);

        RateLimiter::for('mcp', fn (Request $request): Limit => Limit::perMinute(120)->by('mcp:'.($request->user()->id ?? $request->ip())));

        RateLimiter::for('ai-app-sign-in', fn (Request $request): Limit => $request->routeIs('mcp.oauth.register')
            ? Limit::perMinute(30)->by('ai-app-register:'.$request->ip())
            : Limit::perMinute(300)->by('ai-app-sign-in:'.$request->ip()));
    }

    /**
     * Shows not-found and forbidden errors, and in production server errors,
     * as the app's own error page instead of Laravel's. JSON requests keep
     * their JSON errors, requests without a session keep Laravel's plain
     * errors, and local debugging keeps the full error page.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $status = $response->statusCode();
            $request = $response->request;

            if ($request->expectsJson() && $request->header('X-Inertia') === null) {
                return null;
            }

            // The page is drawn around the app, which needs the session. A
            // route outside the web group, such as a webhook, has none.
            if (! $request->hasSession()) {
                return null;
            }

            $isShown = in_array($status, [403, 404], true)
                || (in_array($status, [500, 503], true) && ! config('app.debug'));

            return $isShown
                ? $response->render('error', ['status' => $status])->withSharedData()
                : null;
        });
    }

    /**
     * Copy for the emails Laravel and Fortify send on our behalf.
     */
    protected function configureMail(): void
    {
        VerifyEmail::toMailUsing(fn (mixed $notifiable, string $url): MailMessage => new MailMessage()
            ->subject(__('Confirm your email to finish setting up MomCRM'))
            ->greeting($notifiable instanceof UserEloquentModel ? __('Hi :name,', ['name' => InboxMail::plain($notifiable->name)]) : __('Hi,'))
            ->line(__("Thanks for signing up. Confirm your email address so we know it's really you."))
            ->action(__('Confirm my email'), $url)
            ->line(__("Didn't create a MomCRM account? You can ignore this email — nothing happens unless you click the button.")));
    }

    /**
     * Stable aliases for polymorphic columns (audit and activity subjects), so
     * stored rows do not depend on class names.
     *
     * Enforced: every Eloquent model must have an alias, otherwise
     * getMorphClass() throws. mom/data calls it on every model it wraps, so a
     * new model needs a case in MorphMapKeyEnum (AppServiceProviderTest checks this).
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap(MorphMapKeyEnum::map());
    }

    /**
     * Listeners live in their domains, which Laravel's event discovery does not scan.
     */
    protected function configureListeners(): void
    {
        Event::listen(RecordAccountActivity::EVENTS, RecordAccountActivity::class);
        Event::listen(Verified::class, SendWelcomeNotification::class);
        Event::listen(NotificationSent::class, AnnounceInboxNotification::class);
        Event::listen(AcceptPendingTeamInvitation::EVENTS, AcceptPendingTeamInvitation::class);
        Event::listen(fn (SocialiteWasCalled $event) => $event->extendSocialite('microsoft', MicrosoftProvider::class));

        Socialite::extend(CloudflareConnector::SIGN_IN_DRIVER, fn (Application $app): CloudflareSignIn => new CloudflareSignIn(
            $app->make(Request::class),
            Types::nullableString(config('services.cloudflare.client_id')) ?? '',
            Types::nullableString(config('services.cloudflare.client_secret')) ?? '',
            route('connectors.callback', ['type' => CloudflareConnector::KEY]),
        ));
    }

    /**
     * Register policies. They are keyed to domain DTOs, which Laravel cannot discover.
     */
    protected function configurePolicies(): void
    {
        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(Contract::class, ContractPolicy::class);
        Gate::policy(Secret::class, SecretPolicy::class);
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(Attachment::class, AttachmentPolicy::class);
        Gate::policy(BankTransaction::class, BankTransactionPolicy::class);
        Gate::policy(Charge::class, ChargePolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::policy(Contact::class, ContactPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(EnvironmentVariables::class, EnvironmentPolicy::class);
        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(Deal::class, DealPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(Milestone::class, MilestonePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Record::class, RecordPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Team::class, TeamPolicy::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
