<?php

declare(strict_types=1);

namespace App\SlaPolicy\FormRequests;

use App\Shared\Types;
use App\SlaPolicy\Actions\SaveSlaPolicy;
use App\SlaPolicy\SlaPolicy;
use App\SlaPolicy\SlaPolicyAccess;
use App\SlaPolicy\SlaPolicyValidationRules;
use App\Team\Exceptions\CouldNotViewTeam;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Adds an SLA policy to the team.
 */
final class StoreSlaPolicyFormRequest extends FormRequest
{
    /**
     * @throws CouldNotViewTeam
     */
    public function authorize(): Response
    {
        return SlaPolicyAccess::authorize($this);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return SlaPolicyValidationRules::for($this->teamId());
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => SlaPolicyValidationRules::check($validator, $this->teamId())];
    }

    public function process(): RedirectResponse
    {
        $validated = Types::stringKeyed($this->validated());
        $policy = SaveSlaPolicy::fromSlaPolicy(
            SlaPolicyValidationRules::fill(SlaPolicy::new()->setTeamId($this->teamId()), $validated),
            SlaPolicyValidationRules::customerIds($validated),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $policy->getName()->toString()])]);

        return back();
    }

    private function teamId(): string
    {
        return (string) $this->user()?->current_team_id;
    }
}
