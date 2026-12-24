<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\Actions\UpdateEmailBroadcast;
use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastReadiness;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\EmailBroadcast\Properties\Body;
use App\EmailBroadcast\Properties\ReplyTo;
use App\EmailBroadcast\Properties\SegmentId;
use App\EmailBroadcast\Properties\Subject;
use App\Shared\Table;
use App\Shared\Types;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Saves a draft: its subject, body, the segment it goes to and where
 * answers go. Only a draft can be changed; a scheduled broadcast is
 * cancelled back to a draft first. Owners and admins only.
 */
final class UpdateEmailBroadcastFormRequest extends FormRequest
{
    public EmailBroadcast $broadcast;

    public function __construct()
    {
        parent::__construct();

        $this->broadcast = EmailBroadcast::new();
    }

    /**
     * @throws CouldNotFindEmailBroadcast
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->broadcast = EmailBroadcastAccess::broadcast($this);
        EmailBroadcastAccess::authorizeManaging($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Subject::getNameForValidation() => Subject::getValidationRulesForCreate($this),
            Body::getNameForValidation() => Body::getValidationRulesForCreate($this),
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
            SegmentId::getNameForValidation().'.*' => __('Pick one of your segments.'),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        if ($this->broadcast->getStatus()->toEnum() !== EmailBroadcastStatusEnum::Draft) {
            throw ValidationException::withMessages([EmailBroadcastReadiness::GENERAL => __('Only a draft can be changed.')]);
        }

        $validated = Types::stringKeyed($this->validated());

        UpdateEmailBroadcast::fromEmailBroadcast(
            $this->broadcast
                ->setSubject($validated[Subject::getNameForValidation()] ?? null)
                ->setBody($validated[Body::getNameForValidation()] ?? null)
                ->setReplyTo($validated[ReplyTo::getNameForValidation()] ?? null)
                ->setSegmentId($validated[SegmentId::getNameForValidation()] ?? null),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved.')]);

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            Subject::getNameForValidation() => $this->string(Subject::getNameForValidation())->trim()->toString() ?: null,
            ReplyTo::getNameForValidation() => $this->string(ReplyTo::getNameForValidation())->trim()->toString() ?: null,
        ]);
    }
}
