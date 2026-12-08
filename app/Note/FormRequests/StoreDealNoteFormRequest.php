<?php

declare(strict_types=1);

namespace App\Note\FormRequests;

use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\Exceptions\CouldNotFindDeal;
use App\Note\Actions\CreateNote;
use App\Note\Note;
use App\Note\NoteValidationRules;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Adds a note to a deal, from its page. Anyone who may change the deal may.
 */
final class StoreDealNoteFormRequest extends FormRequest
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

        return Gate::authorize('update', $this->deal);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        return NoteValidationRules::fields($this);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return NoteValidationRules::messages();
    }

    public function process(): RedirectResponse
    {
        CreateNote::fromNote(
            Note::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::only($this->validated(), NoteValidationRules::FIELDS)))
                ->setTeamId($this->deal->getTeamId()->toString())
                ->setSubjectType(MorphMapKeyEnum::Deal->value)
                ->setSubjectId($this->deal->getId()->toString())
                ->setUserId($this->user()?->id),
        );

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(NoteValidationRules::prepare($this));
    }
}
