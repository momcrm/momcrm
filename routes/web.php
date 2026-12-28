<?php

use App\Connector\Controllers\ReceiveCloudflareMailController;
use App\Dashboard\Controllers\ShowDashboardController;
use App\Dashboard\Controllers\ShowWelcomeController;
use App\EmailBroadcast\Controllers\ReceiveSesFeedbackController;
use App\EmailBroadcast\Controllers\TrackEmailBroadcastClickController;
use App\EmailBroadcast\Controllers\TrackEmailBroadcastOpenController;
use App\EmailBroadcastRecipient\Properties\Token as EmailBroadcastRecipientToken;
use App\EmailPreference\Controllers\ShowEmailPreferencesController;
use App\EmailPreference\Controllers\UnsubscribeEmailPreferencesController;
use App\EmailPreference\Controllers\UpdateEmailPreferencesController;
use App\EmailPreference\Properties\Token as EmailPreferenceToken;
use App\LeadForm\Controllers\ShowLeadFormController;
use App\LeadForm\Controllers\ShowLeadFormThanksController;
use App\LeadForm\Controllers\SubmitLeadFormController;
use App\LeadForm\Properties\Token;
use App\Onboarding\Controllers\DismissGettingStartedController;
use App\Onboarding\Middleware\EnsureOnboarded;
use App\Portal\Controllers\ShowPortalDashboardController;
use App\Portal\StaffOrContact;
use App\Search\Controllers\SearchWorkspaceController;
use App\Team\Controllers\ShowTeamLogoController;
use App\Team\Controllers\SwitchCurrentTeamController;
use App\Team\Middleware\KeepSuspendedTeamReadOnly;
use App\TeamInvitation\Controllers\AcceptTeamInvitationController;
use App\TeamInvitation\Controllers\ShowTeamInvitationController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

Route::get('/', StaffOrContact::serve(ShowWelcomeController::class, contact: ShowPortalDashboardController::class, staffMiddleware: []))->name('home');

Route::get('invitations/{token}', ShowTeamInvitationController::class)->name('team-invitations.show');
Route::post('invitations/{token}/accept', AcceptTeamInvitationController::class)
    ->middleware('auth')
    ->name('team-invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', ShowDashboardController::class)->middleware(EnsureOnboarded::class)->name('dashboard');
    Route::post('getting-started/dismiss', DismissGettingStartedController::class)->name('getting-started.dismiss');

    Route::put('current-team', SwitchCurrentTeamController::class)->name('current-team.update');

    Route::get('design-system', fn (): Response => Inertia::render('design-system'))->name('design-system');
    Route::get('search', SearchWorkspaceController::class)->name('search');
});

/**
 * A team's lead form, for anyone with its address. It can be sent from the
 * team's own website too, so it takes no form token, and each address and
 * each form may only send so many.
 */
Route::get('forms/leads/{token}', ShowLeadFormController::class)->where('token', Token::PATTERN)->name('lead-forms.show');
Route::post('forms/leads/{token}', SubmitLeadFormController::class)
    ->where('token', Token::PATTERN)
    ->middleware('throttle:lead-form')
    ->withoutMiddleware([PreventRequestForgery::class, KeepSuspendedTeamReadOnly::class])
    ->name('lead-forms.submit');
Route::get('forms/leads/{token}/thanks', ShowLeadFormThanksController::class)->where('token', Token::PATTERN)->name('lead-forms.thanks');

/**
 * Where someone says whether they want a team's marketing emails, reached
 * from their own link. An unsubscribe is taken while the team is suspended
 * too.
 */
Route::get('email-preferences/{token}', ShowEmailPreferencesController::class)->where('token', EmailPreferenceToken::PATTERN)->name('email-preferences.show');
Route::put('email-preferences/{token}', UpdateEmailPreferencesController::class)
    ->where('token', EmailPreferenceToken::PATTERN)
    ->middleware('throttle:30,1')
    ->withoutMiddleware(KeepSuspendedTeamReadOnly::class)
    ->name('email-preferences.update');

/**
 * Where a mail program unsubscribes someone when they press its own
 * Unsubscribe button: the address a marketing email names in its
 * List-Unsubscribe header. It is posted to by the mail service, not from a
 * page of ours, so it has no session to keep and no form token to send.
 */
Route::post('email-preferences/{token}/unsubscribe', UnsubscribeEmailPreferencesController::class)
    ->where('token', EmailPreferenceToken::PATTERN)
    ->withoutMiddleware('web')
    ->middleware('throttle:30,1')
    ->name('email-preferences.unsubscribe');

/**
 * A team's logo in the emails it sends, loaded by whoever got one.
 */
Route::get('team-logos/{team}', ShowTeamLogoController::class)
    ->whereUuid('team')
    ->withoutMiddleware('web')
    ->name('team-logos.show');

/**
 * What a broadcast's emails point at to say they were opened, and to send
 * a reader on to a link's destination. Reached by whoever got the email,
 * or by their mail service, with the recipient's token in the address:
 * there is no session to keep.
 */
Route::get('e/o/{token}', TrackEmailBroadcastOpenController::class)
    ->where('token', EmailBroadcastRecipientToken::PATTERN)
    ->withoutMiddleware('web')
    ->name('email-broadcasts.open');
Route::get('e/c/{token}', TrackEmailBroadcastClickController::class)
    ->where('token', EmailBroadcastRecipientToken::PATTERN)
    ->withoutMiddleware('web')
    ->middleware('throttle:120,1')
    ->name('email-broadcasts.click');

/**
 * Where the Worker in a connected Cloudflare account hands mail over. It
 * proves itself with a secret of its own, so it has no session to keep and
 * no form token to send.
 */
Route::post('connectors/cloudflare/mail', ReceiveCloudflareMailController::class)
    ->withoutMiddleware('web')
    ->name('connectors.cloudflare.mail');

/**
 * Where Amazon SNS posts the bounces and spam complaints of marketing
 * emails sent through SES. Each message is signed by Amazon.
 */
Route::post('webhooks/ses', ReceiveSesFeedbackController::class)
    ->withoutMiddleware('web')
    ->name('email-broadcasts.ses-feedback');

require __DIR__.'/auth.php';
require __DIR__.'/crm.php';
require __DIR__.'/onboarding.php';
require __DIR__.'/portal.php';
require __DIR__.'/settings.php';

/**
 * Unknown addresses get the 404 page through the web middleware, so it knows
 * who is signed in and can show the app around it.
 */
Route::fallback(fn (): never => abort(404));
