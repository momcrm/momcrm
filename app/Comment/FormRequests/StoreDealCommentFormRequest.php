<?php

declare(strict_types=1);

namespace App\Comment\FormRequests;

use App\Comment\Actions\CreateDealComment;
use App\Comment\Comment;
use App\Comment\Properties\Body;
use App\Comment\Properties\Mentions;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\Exceptions\CouldNotFindDeal;
use App\Shared\Table;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Adds a comment to a deal. Whoever may comment on tickets may comment
 * here: comments share one set of access rules.
 */
final class StoreDealCommentFormRequest extends FormRequest
{
    public Deal $deal;

    public function __construct()
    {
        parent::__construct();

        $this->deal = Deal::new();
    }

    /**
     * @throws CouldNotFindDeal
     */
    public function authorize(): Response
    {
        $this->deal = FindDeal::byIdForTeam((string) $this->route('deal'), $this->user()?->current_team_id);

        if ($this->deal->isNull()) {
            throw CouldNotFindDeal::notFound();
        }

        return Gate::authorize('create', Comment::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Body::getNameForValidation() => Body::getValidationRulesForCreate($this),
            Mentions::getNameForValidation() => ['sometimes', 'array', 'max:20'],
            Mentions::getNameForValidation().'.*' => ['uuid', Rule::exists(Table::TeamUser->value, 'user_id')->where('team_id', $this->user()?->current_team_id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Body::getNameForValidation().'.required' => __('Write a comment first.'),
            Mentions::getNameForValidation().'.*.exists' => __('You can only mention people in your team.'),
        ];
    }

    public function process(): RedirectResponse
    {
        $mentions = array_values(array_unique(Types::stringList($this->validated()[Mentions::getNameForValidation()] ?? [])));

        CreateDealComment::fromComment(
            Comment::new()
                ->setTeamId($this->deal->getTeamId())
                ->setDealId($this->deal->getId())
                ->setUserId((string) $this->user()?->id)
                ->setBody(trim($this->string(Body::getNameForValidation())->toString()))
                ->setMentions($mentions === [] ? null : $mentions),
        );

        return back();
    }
}
