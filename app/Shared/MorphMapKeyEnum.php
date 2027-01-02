<?php

declare(strict_types=1);

namespace App\Shared;

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\AiConnection\AiConnectionEloquentModel;
use App\Article\ArticleEloquentModel;
use App\ArticleCategory\ArticleCategoryEloquentModel;
use App\ArticleLink\ArticleLinkEloquentModel;
use App\ArticleVersion\ArticleVersionEloquentModel;
use App\Asset\AssetEloquentModel;
use App\Attachment\AttachmentEloquentModel;
use App\AuditLog\AuditLogEloquentModel;
use App\BankAccount\BankAccountEloquentModel;
use App\BankRule\BankRuleEloquentModel;
use App\BankTransaction\BankTransactionEloquentModel;
use App\Charge\ChargeEloquentModel;
use App\Choice\ChoiceEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Connector\ConnectorEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Contract\ContractEloquentModel;
use App\Conversation\ConversationEloquentModel;
use App\ConversationParticipant\ConversationParticipantEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomObject\CustomObjectEloquentModel;
use App\Deal\DealEloquentModel;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailScore\EmailScoreEloquentModel;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Favorite\FavoriteEloquentModel;
use App\Folder\FolderEloquentModel;
use App\Group\GroupEloquentModel;
use App\Holiday\HolidayEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Lead\LeadEloquentModel;
use App\LeadForm\LeadFormEloquentModel;
use App\LeaveRequest\LeaveRequestEloquentModel;
use App\Location\LocationEloquentModel;
use App\Mailbox\MailboxEloquentModel;
use App\MailboxMessage\MailboxMessageEloquentModel;
use App\Message\MessageEloquentModel;
use App\Milestone\MilestoneEloquentModel;
use App\Note\NoteEloquentModel;
use App\Passkey\PasskeyEloquentModel;
use App\Payment\PaymentEloquentModel;
use App\PaymentAllocation\PaymentAllocationEloquentModel;
use App\Product\ProductEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Rate\RateEloquentModel;
use App\Record\RecordEloquentModel;
use App\Secret\SecretEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\Service\ServiceEloquentModel;
use App\Shared\Traits\Enum;
use App\Shift\ShiftEloquentModel;
use App\ShiftBreak\ShiftBreakEloquentModel;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\SocialAccount\SocialAccountEloquentModel;
use App\Task\TaskEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamInvitation\TeamInvitationEloquentModel;
use App\TeamUser\TeamUserEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\TimeEntry\TimeEntryEloquentModel;
use App\Timesheet\TimesheetEloquentModel;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;
use App\WorkSchedule\WorkScheduleEloquentModel;
use Illuminate\Database\Eloquent\Model;

/**
 * The morph map: one alias per Eloquent model, enforced in AppServiceProvider.
 *
 * The values are stored in polymorphic columns (audit_logs.auditable_type,
 * activities.subject_type), so never change an existing value. Case names
 * may be renamed freely. Every new EloquentModel needs a case here.
 */
enum MorphMapKeyEnum: string
{
    use Enum;

    case AccessRule = 'access_rule';
    case Activity = 'activity';
    case AiConnection = 'ai_connection';
    case Article = 'article';
    case ArticleCategory = 'article_category';
    case ArticleLink = 'article_link';
    case ArticleVersion = 'article_version';
    case Asset = 'asset';
    case Attachment = 'attachment';
    case AuditLog = 'audit_log';
    case BankAccount = 'bank_account';
    case BankRule = 'bank_rule';
    case BankTransaction = 'bank_transaction';
    case Charge = 'charge';
    case Choice = 'choice';
    case Comment = 'comment';
    case Connector = 'connector';
    case Contact = 'contact';
    case Contract = 'contract';
    case Conversation = 'conversation';
    case ConversationParticipant = 'conversation_participant';
    case Customer = 'customer';
    case CustomField = 'custom_field';
    case CustomObject = 'custom_object';
    case Deal = 'deal';
    case EmailBroadcast = 'email_broadcast';
    case EmailBroadcastRecipient = 'email_broadcast_recipient';
    case EmailCode = 'email_code';
    case EmailPreference = 'email_preference';
    case EmailScore = 'email_score';
    case EmailSequence = 'email_sequence';
    case EmailSequenceMember = 'email_sequence_member';
    case EmailSequenceSend = 'email_sequence_send';
    case EmailSequenceStep = 'email_sequence_step';
    case Favorite = 'favorite';
    case Folder = 'folder';
    case Group = 'group';
    case Holiday = 'holiday';
    case Invoice = 'invoice';
    case InvoiceItem = 'invoice_item';
    case Lead = 'lead';
    case LeadForm = 'lead_form';
    case LeaveRequest = 'leave_request';
    case Location = 'location';
    case Mailbox = 'mailbox';
    case MailboxMessage = 'mailbox_message';
    case Message = 'message';
    case Milestone = 'milestone';
    case Note = 'note';
    case Passkey = 'passkey';
    case Payment = 'payment';
    case PaymentAllocation = 'payment_allocation';
    case Product = 'product';
    case Project = 'project';
    case Rate = 'rate';
    case Record = 'record';
    case Secret = 'secret';
    case Segment = 'segment';
    case Service = 'service';
    case Shift = 'shift';
    case ShiftBreak = 'shift_break';
    case SlaPolicy = 'sla_policy';
    case SocialAccount = 'social_account';
    case Task = 'task';
    case Team = 'team';
    case TeamInvitation = 'team_invitation';
    case TeamUser = 'team_user';
    case Ticket = 'ticket';
    case TimeEntry = 'time_entry';
    case Timesheet = 'timesheet';
    case UpdateConnection = 'update_connection';
    case User = 'user';
    case WorkSchedule = 'work_schedule';

    /**
     * The alias => model class map for Relation::enforceMorphMap().
     *
     * @return array<string, class-string<Model>>
     */
    public static function map(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $key): array => [$key->value => $key->modelClass()])
            ->all();
    }

    /**
     * The alias of a model, as stored in polymorphic columns.
     */
    public static function fromModel(Model $model): self
    {
        return self::from($model->getMorphClass());
    }

    /**
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::AccessRule => AccessRuleEloquentModel::class,
            self::Activity => ActivityEloquentModel::class,
            self::AiConnection => AiConnectionEloquentModel::class,
            self::Article => ArticleEloquentModel::class,
            self::ArticleCategory => ArticleCategoryEloquentModel::class,
            self::ArticleLink => ArticleLinkEloquentModel::class,
            self::ArticleVersion => ArticleVersionEloquentModel::class,
            self::Asset => AssetEloquentModel::class,
            self::Attachment => AttachmentEloquentModel::class,
            self::AuditLog => AuditLogEloquentModel::class,
            self::BankAccount => BankAccountEloquentModel::class,
            self::BankRule => BankRuleEloquentModel::class,
            self::BankTransaction => BankTransactionEloquentModel::class,
            self::Charge => ChargeEloquentModel::class,
            self::Choice => ChoiceEloquentModel::class,
            self::Comment => CommentEloquentModel::class,
            self::Connector => ConnectorEloquentModel::class,
            self::Contact => ContactEloquentModel::class,
            self::Contract => ContractEloquentModel::class,
            self::Conversation => ConversationEloquentModel::class,
            self::ConversationParticipant => ConversationParticipantEloquentModel::class,
            self::Customer => CustomerEloquentModel::class,
            self::CustomField => CustomFieldEloquentModel::class,
            self::CustomObject => CustomObjectEloquentModel::class,
            self::Deal => DealEloquentModel::class,
            self::EmailCode => EmailCodeEloquentModel::class,
            self::EmailBroadcast => EmailBroadcastEloquentModel::class,
            self::EmailBroadcastRecipient => EmailBroadcastRecipientEloquentModel::class,
            self::EmailPreference => EmailPreferenceEloquentModel::class,
            self::EmailScore => EmailScoreEloquentModel::class,
            self::EmailSequence => EmailSequenceEloquentModel::class,
            self::EmailSequenceMember => EmailSequenceMemberEloquentModel::class,
            self::EmailSequenceSend => EmailSequenceSendEloquentModel::class,
            self::EmailSequenceStep => EmailSequenceStepEloquentModel::class,
            self::Favorite => FavoriteEloquentModel::class,
            self::Folder => FolderEloquentModel::class,
            self::Group => GroupEloquentModel::class,
            self::Holiday => HolidayEloquentModel::class,
            self::Invoice => InvoiceEloquentModel::class,
            self::InvoiceItem => InvoiceItemEloquentModel::class,
            self::Lead => LeadEloquentModel::class,
            self::LeadForm => LeadFormEloquentModel::class,
            self::LeaveRequest => LeaveRequestEloquentModel::class,
            self::Location => LocationEloquentModel::class,
            self::Mailbox => MailboxEloquentModel::class,
            self::MailboxMessage => MailboxMessageEloquentModel::class,
            self::Message => MessageEloquentModel::class,
            self::Milestone => MilestoneEloquentModel::class,
            self::Note => NoteEloquentModel::class,
            self::Passkey => PasskeyEloquentModel::class,
            self::Payment => PaymentEloquentModel::class,
            self::PaymentAllocation => PaymentAllocationEloquentModel::class,
            self::Product => ProductEloquentModel::class,
            self::Project => ProjectEloquentModel::class,
            self::Rate => RateEloquentModel::class,
            self::Record => RecordEloquentModel::class,
            self::Secret => SecretEloquentModel::class,
            self::Segment => SegmentEloquentModel::class,
            self::Service => ServiceEloquentModel::class,
            self::Shift => ShiftEloquentModel::class,
            self::ShiftBreak => ShiftBreakEloquentModel::class,
            self::SlaPolicy => SlaPolicyEloquentModel::class,
            self::SocialAccount => SocialAccountEloquentModel::class,
            self::Task => TaskEloquentModel::class,
            self::Team => TeamEloquentModel::class,
            self::TeamInvitation => TeamInvitationEloquentModel::class,
            self::TeamUser => TeamUserEloquentModel::class,
            self::Ticket => TicketEloquentModel::class,
            self::TimeEntry => TimeEntryEloquentModel::class,
            self::Timesheet => TimesheetEloquentModel::class,
            self::UpdateConnection => UpdateConnectionEloquentModel::class,
            self::User => UserEloquentModel::class,
            self::WorkSchedule => WorkScheduleEloquentModel::class,
        };
    }
}
