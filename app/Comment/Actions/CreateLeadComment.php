<?php

declare(strict_types=1);

namespace App\Comment\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Comment\Comment;
use App\Comment\CommentEloquentModel;
use App\Comment\Notifications\MentionedInLeadCommentNotification;
use App\Comment\Properties\Id;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Adds a comment to a lead, and tells everyone @mentioned. Leads have no
 * watchers, so nobody else is notified.
 */
final readonly class CreateLeadComment
{
    public function __construct(
        private Comment $comment,
    ) {}

    public function __invoke(): Comment
    {
        return DB::transaction(function (): Comment {
            if ($this->comment->getId()->isNull()) {
                $this->comment->setId(Id::generate());
            }

            $model = CommentEloquentModel::query()->create($this->comment->forDatabaseCreate());
            $lead = LeadEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->comment->getLeadId()->toString());
            $author = $model->user_id === null ? null : UserEloquentModel::query()->find($model->user_id);
            $mentionedIds = array_values(array_diff($model->mentions ?? [], [$model->user_id]));

            RecordActivity::for(
                type: ActivityTypeEnum::LeadCommented,
                userId: $model->user_id,
                teamId: $model->team_id,
                subject: $lead,
                details: array_filter([
                    'name' => Lead::fromEloquentModel($lead)->getDisplayName(),
                    'actor_name' => $author === null ? $model->sender_name : null,
                ], fn (?string $value): bool => $value !== null),
            );

            $mentioned = UserEloquentModel::query()->whereIn('id', $mentionedIds)->get();

            if ($mentioned->isNotEmpty()) {
                Notification::send($mentioned, new MentionedInLeadCommentNotification($lead, $author, Str::limit($model->body, 140)));
            }

            return Comment::fromEloquentModel($model->refresh());
        });
    }

    public static function fromComment(Comment $comment): Comment
    {
        return new self($comment)->handle();
    }

    public function handle(): Comment
    {
        return $this->__invoke();
    }

    public function execute(): Comment
    {
        return $this->__invoke();
    }
}
