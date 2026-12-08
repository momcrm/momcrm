<?php

declare(strict_types=1);

namespace App\Deal\FormRequests;

use App\Deal\Actions\DeleteDeal;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\Exceptions\CouldNotFindDeal;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

final class DeleteDealFormRequest extends FormRequest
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

        return Gate::authorize('delete', $this->deal);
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
        DeleteDeal::fromDeal($this->deal);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name deleted.', ['name' => $this->deal->getDisplayName()])]);

        return to_route('deals.index');
    }
}
