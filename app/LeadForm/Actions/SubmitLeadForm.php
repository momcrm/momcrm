<?php

declare(strict_types=1);

namespace App\LeadForm\Actions;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Comment\Actions\CreateLeadComment;
use App\Comment\Comment;
use App\Lead\Actions\CreateLead;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\LeadForm\LeadForm;
use App\LeadForm\LeadFormFieldEnum;
use App\LeadForm\Notifications\WebFormLeadNotification;
use App\Shared\Table;
use App\Shared\Types;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes a lead from a filled-in form. It comes from the "Web form" source
 * when the team still has it, goes to the form's owner while they are in
 * the team, and keeps the message as its first comment. The owner is told,
 * or with no owner the team's owners and admins.
 */
final readonly class SubmitLeadForm
{
    /**
     * @param  array<string, string|null>  $values  The form's fields as sent, checked.
     */
    public function __construct(
        private LeadForm $form,
        private array $values,
    ) {}

    public function __invoke(): Lead
    {
        $teamId = $this->form->getTeamId()->toString();
        $ownerId = $this->ownerId($teamId);
        $source = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Web form');
        $message = $this->values[LeadFormFieldEnum::Message->value] ?? null;

        $lead = DB::transaction(function () use ($teamId, $ownerId, $source, $message): Lead {
            $draft = Lead::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::except($this->values, LeadFormFieldEnum::Message->value)))
                ->setTeamId($teamId)
                ->setOwnerId($ownerId)
                ->setSourceId($source->getArchivedAt()->isNull() ? $source->getId()->toNullableString() : null);
            $lead = CreateLead::fromLead($draft, tellsOwner: false, actorName: $draft->getDisplayName());

            if ($message !== null) {
                CreateLeadComment::fromComment(
                    Comment::new()
                        ->setTeamId($teamId)
                        ->setLeadId($lead->getId()->toString())
                        ->setBody($message)
                        ->setSenderName($lead->getDisplayName())
                        ->setSenderEmail($lead->getEmail()->toNullableString()),
                );
            }

            return $lead;
        });

        $model = LeadEloquentModel::query()->withoutGlobalScopes()->findOrFail($lead->getId()->toString());
        $notification = new WebFormLeadNotification($model, $message === null ? null : Str::limit($message, 140));

        $this->toTell($teamId, $ownerId)->each(fn (UserEloquentModel $user) => $user->notify($notification));

        return $lead;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function fromValues(LeadForm $form, array $values): Lead
    {
        return new self($form, $values)->handle();
    }

    public function handle(): Lead
    {
        return $this->__invoke();
    }

    public function execute(): Lead
    {
        return $this->__invoke();
    }

    /**
     * The form's owner, while they are still in the team.
     */
    private function ownerId(string $teamId): ?string
    {
        $ownerId = $this->form->getOwnerId()->toNullableString();

        if ($ownerId === null) {
            return null;
        }

        return DB::table(Table::TeamUser->value)->where('team_id', $teamId)->where('user_id', $ownerId)->exists() ? $ownerId : null;
    }

    /**
     * @return Collection<int, UserEloquentModel>
     */
    private function toTell(string $teamId, ?string $ownerId): Collection
    {
        $ids = $ownerId !== null
            ? [$ownerId]
            : DB::table(Table::TeamUser->value)
                ->where('team_id', $teamId)
                ->whereIn('role', [TeamRoleEnum::Owner->value, TeamRoleEnum::Admin->value])
                ->pluck('user_id')
                ->all();

        return UserEloquentModel::query()->whereIn('id', $ids)->get();
    }
}
