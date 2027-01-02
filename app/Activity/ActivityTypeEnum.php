<?php

declare(strict_types=1);

namespace App\Activity;

use App\Shared\Traits\Enum;

enum ActivityTypeEnum: string
{
    use Enum;

    case AiAppConnected = 'ai_app_connected';
    case AiAppDisconnected = 'ai_app_disconnected';
    case AttachmentAdded = 'attachment_added';
    case BankStatementImported = 'bank_statement_imported';
    case CustomersImported = 'customers_imported';
    case EmailVerified = 'email_verified';
    case EnvironmentApplied = 'environment_applied';
    case EnvironmentVariableAdded = 'environment_variable_added';
    case EnvironmentVariableChanged = 'environment_variable_changed';
    case EnvironmentVariableRemoved = 'environment_variable_removed';
    case EnvironmentVariableRevealed = 'environment_variable_revealed';
    case InvitationAccepted = 'invitation_accepted';
    case InvitationSent = 'invitation_sent';
    case DealAssigned = 'deal_assigned';
    case DealCommented = 'deal_commented';
    case DealCreated = 'deal_created';
    case DealStatusChanged = 'deal_status_changed';
    case DealUpdated = 'deal_updated';
    case LeadAssigned = 'lead_assigned';
    case LeadCommented = 'lead_commented';
    case LeadConverted = 'lead_converted';
    case LeadCreated = 'lead_created';
    case LeadStatusChanged = 'lead_status_changed';
    case LeadUpdated = 'lead_updated';
    case OnboardingCompleted = 'onboarding_completed';
    case PasskeyDeleted = 'passkey_deleted';
    case PasskeyRegistered = 'passkey_registered';
    case PasswordChanged = 'password_changed';
    case PasswordReset = 'password_reset';
    case PortalSignedIn = 'portal_signed_in';
    case PortalSignedOut = 'portal_signed_out';
    case ProfileUpdated = 'profile_updated';
    case ProjectArchived = 'project_archived';
    case ProjectCreated = 'project_created';
    case ProjectRestored = 'project_restored';
    case ProjectStatusChanged = 'project_status_changed';
    case ReceiptSent = 'receipt_sent';
    case RecordCommented = 'record_commented';
    case RecordCreated = 'record_created';
    case RecordUpdated = 'record_updated';
    case RecoveryCodesRegenerated = 'recovery_codes_regenerated';
    case Registered = 'registered';
    case SampleDataAdded = 'sample_data_added';
    case SampleDataRemoved = 'sample_data_removed';
    case ServiceActivated = 'service_activated';
    case ServiceArchived = 'service_archived';
    case ServiceDeactivated = 'service_deactivated';
    case ServiceRateChanged = 'service_rate_changed';
    case ServiceRestored = 'service_restored';
    case SignInFailed = 'sign_in_failed';
    case SignInLockedOut = 'sign_in_locked_out';
    case SignedIn = 'signed_in';
    case SignedOut = 'signed_out';
    case StatementSent = 'statement_sent';
    case TeamLogoChanged = 'team_logo_changed';
    case TeamLogoRemoved = 'team_logo_removed';
    case TeamRenamed = 'team_renamed';
    case TeamSwitched = 'team_switched';
    case TicketArchived = 'ticket_archived';
    case TicketAssigned = 'ticket_assigned';
    case TicketClosed = 'ticket_closed';
    case TicketCommented = 'ticket_commented';
    case TicketOpened = 'ticket_opened';
    case TicketReopened = 'ticket_reopened';
    case TicketRestored = 'ticket_restored';
    case TicketStatusChanged = 'ticket_status_changed';
    case TwoFactorDisabled = 'two_factor_disabled';
    case TwoFactorEnabled = 'two_factor_enabled';
    case UpdateStarted = 'update_started';

    /**
     * The kinds of change that are work on tickets, projects and custom
     * objects' records, as shown in
     * the workspace activity feed (sign-ins and account events are not).
     *
     * @return array<int, self>
     */
    public static function work(): array
    {
        return [
            self::TicketOpened, self::TicketClosed, self::TicketReopened, self::TicketStatusChanged,
            self::TicketAssigned, self::TicketCommented, self::TicketArchived, self::TicketRestored,
            self::ProjectCreated, self::ProjectStatusChanged, self::ProjectArchived, self::ProjectRestored,
            self::RecordCreated, self::RecordUpdated, self::RecordCommented,
            self::LeadCreated, self::LeadUpdated, self::LeadStatusChanged, self::LeadAssigned, self::LeadCommented, self::LeadConverted,
            self::DealCreated, self::DealUpdated, self::DealStatusChanged, self::DealAssigned, self::DealCommented,
            self::ServiceActivated, self::ServiceDeactivated, self::ServiceArchived, self::ServiceRestored, self::ServiceRateChanged,
            self::AttachmentAdded, self::CustomersImported,
        ];
    }

    /**
     * A short, human-readable description for activity lists.
     */
    public function label(): string
    {
        return match ($this) {
            self::AiAppConnected => 'Connected an AI app',
            self::AiAppDisconnected => 'Disconnected an AI app',
            self::AttachmentAdded => 'Attached a file',
            self::BankStatementImported => 'Imported a bank statement',
            self::CustomersImported => 'Imported companies',
            self::EmailVerified => 'Verified email address',
            self::EnvironmentApplied => 'Applied the environment',
            self::EnvironmentVariableAdded => 'Added an environment variable',
            self::EnvironmentVariableChanged => 'Changed an environment variable',
            self::EnvironmentVariableRemoved => 'Removed an environment variable',
            self::EnvironmentVariableRevealed => 'Revealed an environment variable',
            self::InvitationAccepted => 'Joined the team',
            self::InvitationSent => 'Invited someone to the team',
            self::DealAssigned => 'Gave a deal an owner',
            self::DealCommented => 'Commented on a deal',
            self::DealCreated => 'Added a deal',
            self::DealStatusChanged => 'Changed a deal\'s status',
            self::DealUpdated => 'Changed a deal',
            self::LeadAssigned => 'Gave a lead an owner',
            self::LeadConverted => 'Converted a lead into a deal',
            self::LeadCommented => 'Commented on a lead',
            self::LeadCreated => 'Added a lead',
            self::LeadStatusChanged => 'Changed a lead\'s status',
            self::LeadUpdated => 'Changed a lead',
            self::OnboardingCompleted => 'Finished setting up MomCRM',
            self::PasskeyDeleted => 'Removed a passkey',
            self::PasskeyRegistered => 'Added a passkey',
            self::PasswordChanged => 'Changed password',
            self::PasswordReset => 'Reset password',
            self::PortalSignedIn => 'Signed in to the company portal',
            self::PortalSignedOut => 'Signed out of the company portal',
            self::ProfileUpdated => 'Updated profile',
            self::ProjectArchived => 'Archived a project',
            self::ProjectCreated => 'Created a project',
            self::ProjectRestored => 'Restored a project',
            self::ProjectStatusChanged => 'Changed a project\'s status',
            self::ReceiptSent => 'Emailed a payment receipt',
            self::RecordCommented => 'Commented on a record',
            self::RecordCreated => 'Added a record',
            self::RecordUpdated => 'Changed a record',
            self::RecoveryCodesRegenerated => 'Regenerated recovery codes',
            self::Registered => 'Created account',
            self::SampleDataAdded => 'Added sample data',
            self::SampleDataRemoved => 'Removed the sample data',
            self::ServiceActivated => 'Turned a service on',
            self::ServiceArchived => 'Archived a service',
            self::ServiceDeactivated => 'Turned a service off',
            self::ServiceRateChanged => 'Changed a service\'s rate',
            self::ServiceRestored => 'Restored a service',
            self::SignInFailed => 'Failed to sign in',
            self::SignInLockedOut => 'Locked out after too many sign-in attempts',
            self::SignedIn => 'Signed in',
            self::SignedOut => 'Signed out',
            self::StatementSent => 'Emailed a statement',
            self::TeamLogoChanged => 'Changed the team\'s logo',
            self::TeamLogoRemoved => 'Removed the team\'s logo',
            self::TeamRenamed => 'Renamed the team',
            self::TeamSwitched => 'Switched to this team',
            self::TicketArchived => 'Archived a ticket',
            self::TicketAssigned => 'Assigned a ticket',
            self::TicketClosed => 'Closed a ticket',
            self::TicketCommented => 'Commented on a ticket',
            self::TicketOpened => 'Opened a ticket',
            self::TicketReopened => 'Reopened a ticket',
            self::TicketRestored => 'Restored a ticket',
            self::TicketStatusChanged => 'Changed a ticket\'s status',
            self::TwoFactorDisabled => 'Disabled two-factor authentication',
            self::TwoFactorEnabled => 'Enabled two-factor authentication',
            self::UpdateStarted => 'Started an update of MomCRM',
        };
    }
}
