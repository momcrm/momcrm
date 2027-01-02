<?php

use App\AccessRule\Controllers\DeleteAccessRuleController;
use App\AccessRule\Controllers\ListAccessRulesController;
use App\AccessRule\Controllers\StoreAccessRuleController;
use App\AccessRule\Controllers\UpdateAccessRuleController;
use App\Activity\Controllers\ListAccountActivityController;
use App\Activity\Controllers\ListTeamActivityController;
use App\AiConnection\Controllers\DisconnectAiAppController;
use App\AiConnection\Controllers\ListAiConnectionsController;
use App\ArticleCategory\Controllers\DeleteArticleCategoryController;
use App\ArticleCategory\Controllers\ListArticleCategoriesController;
use App\ArticleCategory\Controllers\StoreArticleCategoryController;
use App\ArticleCategory\Controllers\UpdateArticleCategoryController;
use App\Attendance\Controllers\ShowAttendanceSettingsController;
use App\BankAccount\Controllers\DeleteBankAccountController;
use App\BankAccount\Controllers\ListBankAccountsController;
use App\BankAccount\Controllers\StoreBankAccountController;
use App\BankAccount\Controllers\UpdateBankAccountController;
use App\BankRule\Controllers\DeleteBankRuleController;
use App\BankRule\Controllers\StoreBankRuleController;
use App\BankRule\Controllers\UpdateBankRuleController;
use App\Choice\Controllers\ArchiveChoiceController;
use App\Choice\Controllers\DeleteChoiceController;
use App\Choice\Controllers\ReorderChoicesController;
use App\Choice\Controllers\RestoreChoiceController;
use App\Choice\Controllers\ShowWorkflowController;
use App\Choice\Controllers\StoreChoiceController;
use App\Choice\Controllers\UpdateChoiceController;
use App\Connector\Controllers\ConnectConnectorController;
use App\Connector\Controllers\DeleteConnectorController;
use App\Connector\Controllers\HandleConnectorCallbackController;
use App\Connector\Controllers\ShowConnectorsController;
use App\Connector\Controllers\StoreConnectorController;
use App\CustomField\Controllers\ArchiveCustomFieldController;
use App\CustomField\Controllers\DeleteCustomFieldController;
use App\CustomField\Controllers\ReorderCustomFieldsController;
use App\CustomField\Controllers\RestoreCustomFieldController;
use App\CustomField\Controllers\ShowCustomFieldsController;
use App\CustomField\Controllers\StoreCustomFieldController;
use App\CustomField\Controllers\UpdateCustomFieldController;
use App\CustomObject\Controllers\ArchiveCustomObjectController;
use App\CustomObject\Controllers\DeleteCustomObjectController;
use App\CustomObject\Controllers\ReorderCustomObjectsController;
use App\CustomObject\Controllers\RestoreCustomObjectController;
use App\CustomObject\Controllers\ShowCustomObjectsController;
use App\CustomObject\Controllers\ShowObjectFieldsController;
use App\CustomObject\Controllers\ShowObjectsOverviewController;
use App\CustomObject\Controllers\StoreCustomObjectController;
use App\CustomObject\Controllers\UpdateCustomObjectController;
use App\Environment\Controllers\ApplyEnvironmentController;
use App\Environment\Controllers\DeleteEnvironmentVariableController;
use App\Environment\Controllers\RevealEnvironmentVariableController;
use App\Environment\Controllers\ShowEnvironmentController;
use App\Environment\Controllers\StoreEnvironmentVariableController;
use App\Environment\Controllers\UpdateEnvironmentVariableController;
use App\Holiday\Controllers\DeleteHolidayController;
use App\Holiday\Controllers\StoreHolidayController;
use App\Inbox\Controllers\EditNotificationEmailsController;
use App\Inbox\Controllers\UpdateNotificationEmailsController;
use App\LeadForm\Controllers\RegenerateLeadFormTokenController;
use App\LeadForm\Controllers\ShowLeadFormSettingsController;
use App\LeadForm\Controllers\UpdateLeadFormController;
use App\Mailbox\Controllers\DeleteMailboxController;
use App\Mailbox\Controllers\ShowEmailSettingsController;
use App\Mailbox\Controllers\StoreMailboxController;
use App\Mailbox\Controllers\SyncMailboxController;
use App\Mailbox\Controllers\UpdateMailboxController;
use App\Product\Controllers\ArchiveProductController;
use App\Product\Controllers\ListProductsController;
use App\Product\Controllers\RestoreProductController;
use App\Product\Controllers\StoreProductController;
use App\Product\Controllers\UpdateProductController;
use App\Rate\Controllers\ArchiveRateController;
use App\Rate\Controllers\ListRatesController;
use App\Rate\Controllers\RestoreRateController;
use App\Rate\Controllers\StoreRateController;
use App\Rate\Controllers\UpdateRateController;
use App\Release\Controllers\CheckForUpdatesController;
use App\Release\Controllers\ConnectCoolifyController;
use App\Release\Controllers\ConnectRailwayController;
use App\Release\Controllers\DisconnectUpdateHostController;
use App\Release\Controllers\StartUpdateController;
use App\SlaPolicy\Controllers\DeleteSlaPolicyController;
use App\SlaPolicy\Controllers\ListSlaPoliciesController;
use App\SlaPolicy\Controllers\StoreSlaPolicyController;
use App\SlaPolicy\Controllers\UpdateSlaPolicyController;
use App\Team\Controllers\DeleteTeamLogoController;
use App\Team\Controllers\EditBillingDetailsController;
use App\Team\Controllers\EditSidebarController;
use App\Team\Controllers\EditTeamController;
use App\Team\Controllers\ResetSidebarController;
use App\Team\Controllers\UpdateAiAppsAccessController;
use App\Team\Controllers\UpdateBillingDetailsController;
use App\Team\Controllers\UpdateSecretConfirmationController;
use App\Team\Controllers\UpdateSidebarController;
use App\Team\Controllers\UpdateTeamController;
use App\Team\Controllers\UpdateTeamLogoController;
use App\TeamInvitation\Controllers\DeleteTeamInvitationController;
use App\TeamInvitation\Controllers\ResendTeamInvitationController;
use App\TeamInvitation\Controllers\StoreTeamInvitationController;
use App\Timesheet\Controllers\UpdateTimesheetSettingsController;
use App\User\Controllers\CancelEmailChangeController;
use App\User\Controllers\ConfirmEmailChangeController;
use App\User\Controllers\DeleteProfileController;
use App\User\Controllers\EditProfileController;
use App\User\Controllers\EditSecurityController;
use App\User\Controllers\ResendEmailChangeCodeController;
use App\User\Controllers\UpdatePasswordController;
use App\User\Controllers\UpdateProfileController;
use App\WorkSchedule\Controllers\AssignWorkScheduleController;
use App\WorkSchedule\Controllers\DeleteWorkScheduleController;
use App\WorkSchedule\Controllers\MakeDefaultWorkScheduleController;
use App\WorkSchedule\Controllers\StoreWorkScheduleController;
use App\WorkSchedule\Controllers\UpdateWorkScheduleController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', EditProfileController::class)->name('profile.edit');
    Route::patch('settings/profile', UpdateProfileController::class)->name('profile.update');
    Route::post('settings/profile/email', ConfirmEmailChangeController::class)
        ->middleware('throttle:email-code-verify')
        ->name('profile.email.confirm');
    Route::post('settings/profile/email/code', ResendEmailChangeCodeController::class)
        ->middleware('throttle:email-code-send')
        ->name('profile.email.resend');
    Route::delete('settings/profile/email', CancelEmailChangeController::class)->name('profile.email.cancel');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', DeleteProfileController::class)
        ->middleware('password.confirm')
        ->name('profile.destroy');

    Route::get('settings/security', EditSecurityController::class)
        ->middleware('password.confirm')
        ->name('security.edit');

    Route::get('settings/notifications', EditNotificationEmailsController::class)->name('notification-settings.edit');
    Route::put('settings/notifications', UpdateNotificationEmailsController::class)->name('notification-settings.update');

    Route::put('settings/password', UpdatePasswordController::class)
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/team', EditTeamController::class)->name('team.edit');
    Route::patch('settings/team', UpdateTeamController::class)->name('team.update');
    Route::post('settings/team/logo', UpdateTeamLogoController::class)->name('team.logo.update');
    Route::delete('settings/team/logo', DeleteTeamLogoController::class)->name('team.logo.destroy');
    // Or a browser left signed in could make its last confirmation last longer.
    Route::patch('settings/team/secret-confirmation', UpdateSecretConfirmationController::class)
        ->middleware('password.confirm')
        ->name('team.secret-confirmation.update');
    Route::patch('settings/team/ai-apps', UpdateAiAppsAccessController::class)
        ->middleware('password.confirm')
        ->name('team.ai-apps.update');

    Route::get('settings/ai-apps', ListAiConnectionsController::class)->name('ai-connections.index');
    Route::delete('settings/ai-apps/{connection}', DisconnectAiAppController::class)
        ->whereUuid('connection')
        ->name('ai-connections.destroy');
    // Invitations email whoever the team names, so each person only sends so many an hour.
    Route::post('settings/team/invitations', StoreTeamInvitationController::class)
        ->middleware('throttle:10,60')
        ->name('team.invitations.store');
    Route::delete('settings/team/invitations/{invitation}', DeleteTeamInvitationController::class)->name('team.invitations.destroy');
    Route::post('settings/team/invitations/{invitation}/resend', ResendTeamInvitationController::class)
        ->middleware('throttle:30,60')
        ->name('team.invitations.resend');
    Route::get('settings/team/activity', ListTeamActivityController::class)->name('team-activity.index');

    Route::get('settings/sidebar', EditSidebarController::class)->name('sidebar-settings.edit');
    Route::put('settings/sidebar', UpdateSidebarController::class)->name('sidebar-settings.update');
    Route::delete('settings/sidebar', ResetSidebarController::class)->name('sidebar-settings.reset');

    Route::get('settings/billing', EditBillingDetailsController::class)->name('billing.edit');
    Route::patch('settings/billing', UpdateBillingDetailsController::class)->name('billing.update');

    Route::get('settings/access-rules', ListAccessRulesController::class)->name('access-rules.index');
    Route::post('settings/access-rules', StoreAccessRuleController::class)->name('access-rules.store');
    Route::put('settings/access-rules/{accessRule}', UpdateAccessRuleController::class)->name('access-rules.update');
    Route::delete('settings/access-rules/{accessRule}', DeleteAccessRuleController::class)->name('access-rules.destroy');

    Route::get('settings/workflow', ShowWorkflowController::class)->name('workflow.edit');
    Route::post('settings/choices', StoreChoiceController::class)->name('choices.store');
    Route::put('settings/choices/order', ReorderChoicesController::class)->name('choices.reorder');
    Route::patch('settings/choices/{choice}', UpdateChoiceController::class)->whereUuid('choice')->name('choices.update');
    Route::post('settings/choices/{choice}/archive', ArchiveChoiceController::class)->whereUuid('choice')->name('choices.archive');
    Route::post('settings/choices/{choice}/restore', RestoreChoiceController::class)->whereUuid('choice')->name('choices.restore');
    Route::delete('settings/choices/{choice}', DeleteChoiceController::class)->whereUuid('choice')->name('choices.destroy');

    Route::get('settings/slas', ListSlaPoliciesController::class)->name('sla-policies.index');
    Route::post('settings/slas', StoreSlaPolicyController::class)->name('sla-policies.store');
    Route::put('settings/slas/{slaPolicy}', UpdateSlaPolicyController::class)->whereUuid('slaPolicy')->name('sla-policies.update');
    Route::delete('settings/slas/{slaPolicy}', DeleteSlaPolicyController::class)->whereUuid('slaPolicy')->name('sla-policies.destroy');

    Route::get('settings/rates', ListRatesController::class)->name('rates.index');
    Route::post('settings/rates', StoreRateController::class)->name('rates.store');
    Route::put('settings/rates/{rate}', UpdateRateController::class)->whereUuid('rate')->name('rates.update');
    Route::post('settings/rates/{rate}/archive', ArchiveRateController::class)->whereUuid('rate')->name('rates.archive');
    Route::post('settings/rates/{rate}/restore', RestoreRateController::class)->whereUuid('rate')->name('rates.restore');

    Route::get('settings/bank-feeds', ListBankAccountsController::class)->name('bank-accounts.index');
    Route::post('settings/bank-accounts', StoreBankAccountController::class)->name('bank-accounts.store');
    Route::put('settings/bank-accounts/{bankAccount}', UpdateBankAccountController::class)->whereUuid('bankAccount')->name('bank-accounts.update');
    Route::delete('settings/bank-accounts/{bankAccount}', DeleteBankAccountController::class)->whereUuid('bankAccount')->name('bank-accounts.destroy');
    Route::post('settings/bank-rules', StoreBankRuleController::class)->name('bank-rules.store');
    Route::put('settings/bank-rules/{bankRule}', UpdateBankRuleController::class)->whereUuid('bankRule')->name('bank-rules.update');
    Route::delete('settings/bank-rules/{bankRule}', DeleteBankRuleController::class)->whereUuid('bankRule')->name('bank-rules.destroy');

    Route::get('settings/attendance', ShowAttendanceSettingsController::class)->name('attendance-settings.edit');
    Route::post('settings/work-schedules', StoreWorkScheduleController::class)->name('work-schedules.store');
    Route::put('settings/work-schedules/{workSchedule}', UpdateWorkScheduleController::class)->whereUuid('workSchedule')->name('work-schedules.update');
    Route::delete('settings/work-schedules/{workSchedule}', DeleteWorkScheduleController::class)->whereUuid('workSchedule')->name('work-schedules.destroy');
    Route::post('settings/work-schedules/{workSchedule}/default', MakeDefaultWorkScheduleController::class)->whereUuid('workSchedule')->name('work-schedules.make-default');
    Route::put('settings/attendance/timesheets', UpdateTimesheetSettingsController::class)->name('timesheets.settings');
    Route::put('settings/attendance/members/{member}', AssignWorkScheduleController::class)->whereUuid('member')->name('work-schedules.assign');
    Route::post('settings/holidays', StoreHolidayController::class)->name('holidays.store');
    Route::delete('settings/holidays/{holiday}', DeleteHolidayController::class)->whereUuid('holiday')->name('holidays.destroy');

    Route::get('settings/knowledge-base', ListArticleCategoriesController::class)->name('article-categories.index');
    Route::post('settings/article-categories', StoreArticleCategoryController::class)->name('article-categories.store');
    Route::put('settings/article-categories/{category}', UpdateArticleCategoryController::class)->whereUuid('category')->name('article-categories.update');
    Route::delete('settings/article-categories/{category}', DeleteArticleCategoryController::class)->whereUuid('category')->name('article-categories.destroy');

    Route::get('settings/products', ListProductsController::class)->name('products.index');
    Route::post('settings/products', StoreProductController::class)->name('products.store');
    Route::put('settings/products/{product}', UpdateProductController::class)->whereUuid('product')->name('products.update');
    Route::post('settings/products/{product}/archive', ArchiveProductController::class)->whereUuid('product')->name('products.archive');
    Route::post('settings/products/{product}/restore', RestoreProductController::class)->whereUuid('product')->name('products.restore');

    Route::get('settings/custom-fields', ShowCustomFieldsController::class)->name('custom-fields.edit');
    Route::post('settings/custom-fields', StoreCustomFieldController::class)->name('custom-fields.store');
    Route::put('settings/custom-fields/order', ReorderCustomFieldsController::class)->name('custom-fields.reorder');
    Route::patch('settings/custom-fields/{customField}', UpdateCustomFieldController::class)->whereUuid('customField')->name('custom-fields.update');
    Route::post('settings/custom-fields/{customField}/archive', ArchiveCustomFieldController::class)->whereUuid('customField')->name('custom-fields.archive');
    Route::post('settings/custom-fields/{customField}/restore', RestoreCustomFieldController::class)->whereUuid('customField')->name('custom-fields.restore');
    Route::delete('settings/custom-fields/{customField}', DeleteCustomFieldController::class)->whereUuid('customField')->name('custom-fields.destroy');

    Route::get('settings/objects', ShowCustomObjectsController::class)->name('custom-objects.edit');
    Route::get('settings/objects/overview', ShowObjectsOverviewController::class)->name('custom-objects.overview');
    Route::get('settings/objects/{object}', ShowObjectFieldsController::class)->where('object', '[a-z]+|[0-9a-f-]{36}')->name('custom-objects.fields');
    Route::post('settings/objects', StoreCustomObjectController::class)->name('custom-objects.store');
    Route::put('settings/objects/order', ReorderCustomObjectsController::class)->name('custom-objects.reorder');
    Route::patch('settings/objects/{customObject}', UpdateCustomObjectController::class)->whereUuid('customObject')->name('custom-objects.update');
    Route::post('settings/objects/{customObject}/archive', ArchiveCustomObjectController::class)->whereUuid('customObject')->name('custom-objects.archive');
    Route::post('settings/objects/{customObject}/restore', RestoreCustomObjectController::class)->whereUuid('customObject')->name('custom-objects.restore');
    Route::delete('settings/objects/{customObject}', DeleteCustomObjectController::class)->whereUuid('customObject')->name('custom-objects.destroy');

    Route::get('settings/lead-form', ShowLeadFormSettingsController::class)->name('lead-form-settings.edit');
    Route::put('settings/lead-form', UpdateLeadFormController::class)->name('lead-form-settings.update');
    Route::post('settings/lead-form/token', RegenerateLeadFormTokenController::class)->name('lead-form-settings.token');

    Route::get('settings/connectors', ShowConnectorsController::class)->name('connectors.index');
    // Connecting a mail server makes this server connect to whatever host was typed, so it is limited.
    Route::post('settings/connectors/{type}', StoreConnectorController::class)
        ->middleware('throttle:20,1')
        ->name('connectors.store');
    Route::get('settings/connectors/{type}/connect', ConnectConnectorController::class)->name('connectors.connect');
    Route::get('settings/connectors/{type}/callback', HandleConnectorCallbackController::class)->name('connectors.callback');
    Route::delete('settings/connectors/{connector}', DeleteConnectorController::class)->whereUuid('connector')->name('connectors.destroy');

    Route::get('settings/email', ShowEmailSettingsController::class)->name('mailboxes.index');
    Route::post('settings/email/mailboxes', StoreMailboxController::class)->name('mailboxes.store');
    Route::put('settings/email/mailboxes/{mailbox}', UpdateMailboxController::class)->whereUuid('mailbox')->name('mailboxes.update');
    Route::delete('settings/email/mailboxes/{mailbox}', DeleteMailboxController::class)->whereUuid('mailbox')->name('mailboxes.destroy');
    Route::post('settings/email/mailboxes/{mailbox}/sync', SyncMailboxController::class)->whereUuid('mailbox')->name('mailboxes.sync');

    Route::get('settings/environment', ShowEnvironmentController::class)->name('environment.edit');
    Route::post('settings/environment/check-for-updates', CheckForUpdatesController::class)->name('environment.check-for-updates');
    Route::post('settings/environment/update', StartUpdateController::class)->name('environment.update.start');
    Route::post('settings/environment/update/railway', ConnectRailwayController::class)->name('environment.update.railway');
    Route::post('settings/environment/update/coolify', ConnectCoolifyController::class)->name('environment.update.coolify');
    Route::delete('settings/environment/update/{method}', DisconnectUpdateHostController::class)->whereIn('method', ['railway', 'coolify'])->name('environment.update.disconnect');
    // Changing a variable needs it as much as revealing one: a new mail
    // server would be sent everyone's codes.
    Route::middleware('password.confirm')->group(function () {
        Route::post('settings/environment/apply', ApplyEnvironmentController::class)->name('environment.apply');
        Route::post('settings/environment/variables', StoreEnvironmentVariableController::class)->name('environment.variables.store');
        Route::patch('settings/environment/variables/{variable}', UpdateEnvironmentVariableController::class)->where('variable', '[A-Za-z_][A-Za-z0-9_.]*')->name('environment.variables.update');
        Route::delete('settings/environment/variables/{variable}', DeleteEnvironmentVariableController::class)->where('variable', '[A-Za-z_][A-Za-z0-9_.]*')->name('environment.variables.destroy');
        Route::post('settings/environment/variables/{variable}/reveal', RevealEnvironmentVariableController::class)
            ->where('variable', '[A-Za-z_][A-Za-z0-9_.]*')
            ->middleware('throttle:reveal-secret')
            ->name('environment.variables.reveal');
    });

    Route::get('settings/activity', ListAccountActivityController::class)->name('activity.index');

    Route::get('settings/appearance', fn (): Response => Inertia::render('settings/appearance'))->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
