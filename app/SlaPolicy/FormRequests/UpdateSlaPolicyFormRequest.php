<?php

declare(strict_types=1);

namespace App\SlaPolicy\FormRequests;

use App\Shared\Types;
use App\SlaPolicy\Actions\FindSlaPolicy;
use App\SlaPolicy\Actions\SaveSlaPolicy;
use App\SlaPolicy\Exceptions\CouldNotFindSlaPolicy;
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
 * Changes an SLA policy and the companies held to it. Tickets already timed
 * keep their due times.
 */
final class UpdateSlaPolicyFormRequest extends FormRequest
{
    public SlaPolicy $policy;

    public function __construct()
    {
        parent::__construct();

        $this->policy = SlaPolicy::new();
    }

    /**
     * @throws CouldNotViewTeam
     * @throws CouldNotFindSlaPolicy
     */
    public function authorize(): Response
    {
        $this->policy = FindSlaPolicy::byIdForTeam((string) $this->route('slaPolicy'), SlaPolicyAccess::team($this)->getId()->toString());

        if ($this->policy->isNull()) {
            throw CouldNotFindSlaPolicy::notFound();
        }

        return SlaPolicyAccess::authorize($this);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return SlaPolicyValidationRules::for($this->policy->getTeamId()->toString());
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => SlaPolicyValidationRules::check($validator, $this->policy->getTeamId()->toString())];
    }

    public function process(): RedirectResponse
    {
        $validated = Types::stringKeyed($this->validated());
        $policy = SaveSlaPolicy::fromSlaPolicy(
            SlaPolicyValidationRules::fill($this->policy, $validated),
            SlaPolicyValidationRules::customerIds($validated),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name saved.', ['name' => $policy->getName()->toString()])]);

        return back();
    }
}
