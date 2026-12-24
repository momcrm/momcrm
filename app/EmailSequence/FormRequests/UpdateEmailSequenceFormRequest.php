<?php

declare(strict_types=1);

namespace App\EmailSequence\FormRequests;

use App\EmailSequence\Actions\UpdateEmailSequence;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequence\Properties\Name;
use App\EmailSequence\Properties\ReplyTo;
use App\EmailSequence\Properties\SegmentId;
use App\Shared\Table;
use App\Shared\Types;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Saves a sequence's name, where answers go and its segment. The segment
 * can be changed until the sequence is first turned on; from then on the
 * people going through it came from that segment, so it is fixed. Owners
 * and admins only.
 */
final class UpdateEmailSequenceFormRequest extends FormRequest
{
    public EmailSequence $sequence;

    public function __construct()
    {
        parent::__construct();

        $this->sequence = EmailSequence::new();
    }

    /**
     * @throws CouldNotFindEmailSequence
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->sequence = EmailSequenceAccess::sequence($this);
        EmailSequenceAccess::authorizeManaging($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Name::getNameForValidation() => Name::getValidationRulesForCreate($this),
            ReplyTo::getNameForValidation() => ReplyTo::getValidationRulesForCreate($this),
            SegmentId::getNameForValidation() => [
                'nullable',
                'uuid',
                Rule::exists(Table::Segments->value, 'id')->where('team_id', $this->user()?->current_team_id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Name::getNameForValidation().'.required' => __('Give the sequence a name.'),
            SegmentId::getNameForValidation().'.*' => __('Pick one of your segments.'),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        $validated = Types::stringKeyed($this->validated());
        $segmentId = Types::nullableString($validated[SegmentId::getNameForValidation()] ?? null);

        if ($this->sequence->getStartedAt()->isNotNull() && $segmentId !== $this->sequence->getSegmentId()->toNullableString()) {
            throw ValidationException::withMessages([SegmentId::getNameForValidation() => __('The segment cannot be changed once the sequence has been turned on.')]);
        }

        UpdateEmailSequence::fromEmailSequence(
            $this->sequence
                ->setName($validated[Name::getNameForValidation()] ?? null)
                ->setReplyTo($validated[ReplyTo::getNameForValidation()] ?? null)
                ->setSegmentId($segmentId),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sequence saved.')]);

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            Name::getNameForValidation() => $this->string(Name::getNameForValidation())->trim()->toString(),
            ReplyTo::getNameForValidation() => $this->string(ReplyTo::getNameForValidation())->trim()->toString() ?: null,
        ]);
    }
}
