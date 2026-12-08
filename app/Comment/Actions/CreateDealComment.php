<?php

declare(strict_types=1);

namespace App\Comment\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Comment\Comment;
use App\Comment\CommentEloquentModel;
use App\Comment\Notifications\MentionedInDealCommentNotification;
use App\Comment\Properties\Id;
use App\Deal\Deal;
use App\Deal\DealEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Adds a comment to a deal, and tells everyone @mentioned. Deals have no
 * watchers, so nobody else is notified.
 */
final readonly class CreateDealComment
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
            $deal = DealEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->comment->getDealId()->toString());
            $author = $model->user_id === null ? null : UserEloquentModel::query()->find($model->user_id);
            $mentionedIds = array_values(array_diff($model->mentions ?? [], [$model->user_id]));

            RecordActivity::for(
                type: ActivityTypeEnum::DealCommented,
                userId: $model->user_id,
                teamId: $model->team_id,
                subject: $deal,
                details: ['name' => Deal::fromEloquentModel($deal)->getDisplayName()],
            );

            $mentioned = UserEloquentModel::query()->whereIn('id', $mentionedIds)->get();

            if ($mentioned->isNotEmpty()) {
                Notification::send($mentioned, new MentionedInDealCommentNotification($deal, $author, Str::limit($model->body, 140)));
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
