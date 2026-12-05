<?php

declare(strict_types=1);

namespace App\SlaPolicy\FormRequests;

use App\SlaPolicy\Actions\DeleteSlaPolicy;
use App\SlaPolicy\Actions\FindSlaPolicy;
use App\SlaPolicy\Exceptions\CouldNotFindSlaPolicy;
use App\SlaPolicy\SlaPolicy;
use App\SlaPolicy\SlaPolicyAccess;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Deletes an SLA policy. Its companies fall back to the team's default;
 * tickets already timed keep their due times.
 */
final class DeleteSlaPolicyFormRequest extends FormRequest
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
        return [];
    }

    public function process(): RedirectResponse
    {
        DeleteSlaPolicy::fromSlaPolicy($this->policy);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name deleted.', ['name' => $this->policy->getName()->toString()])]);

        return back();
    }
}
