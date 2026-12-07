<?php

declare(strict_types=1);

namespace App\Service\FormRequests;

use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Service\Actions\FindService;
use App\Service\Actions\MakeServiceShortName;
use App\Service\Actions\UpdateService;
use App\Service\Exceptions\CouldNotFindService;
use App\Service\Service;
use App\Service\ServiceValidationRules;
use App\Shared\CurrencyEnum;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Changes one or a few details of a service in place, as the cells of the
 * services table do. Fields left out keep their value, and the result is
 * checked with the same rules as the service's settings form. Its rate and
 * status keep their own actions, so each change shows in its activity.
 */
final class PatchServiceFormRequest extends FormRequest
{
    /** The details the service's settings form saves, which a cell can change. */
    private const array FIELDS = ['name', 'short_name', 'quantity', 'billing_period_in_months', 'billing_starts_on', 'ends_on', 'location_id', 'contact_id', 'auto_renew', 'note'];

    public Service $service;

    public function __construct()
    {
        parent::__construct();

        $this->service = Service::new();
    }

    /**
     * @throws CouldNotFindService
     */
    public function authorize(): Response
    {
        $this->loadService();

        return Gate::authorize('update', $this->service);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        return [
            ...ServiceValidationRules::for($this, $this->service->getCustomerId()->toString(), $this->service->getId()->toString()),
            ...CustomFieldValueRules::for($this->service->getTeamId()->toString(), CustomFieldTargetEnum::Service, $this->service->getCustomFields()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ServiceValidationRules::messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CustomFieldValueRules::attributes($this->service->getTeamId()->toString(), CustomFieldTargetEnum::Service);
    }

    public function process(): RedirectResponse
    {
        $validated = $this->validated();
        $customFields = CustomFieldValues::getNameForValidation();
        $this->service->setPropertyIfExists(Types::stringKeyed(Arr::only($validated, self::FIELDS)));

        if (array_key_exists($customFields, $validated)) {
            $this->service->setCustomFields(CustomFieldValueRules::merge(
                $this->service->getTeamId()->toString(),
                CustomFieldTargetEnum::Service,
                $this->service->getCustomFields(),
                $validated[$customFields],
            ));
        }

        if (blank($this->service->getShortName()->toNullableString())) {
            $this->service->setShortName(MakeServiceShortName::for($this->service->getName()->toString(), $this->service->getCustomerId()->toString(), $this->service->getId()->toString()));
        }

        UpdateService::fromService($this->service);

        return back();
    }

    /**
     * Runs before authorize(), so it loads the service itself.
     *
     * @throws CouldNotFindService
     */
    protected function prepareForValidation(): void
    {
        $this->loadService();

        $this->merge(array_merge(
            Arr::only($this->service->toSummary(null, CurrencyEnum::default()), self::FIELDS),
            $this->all(),
        ));
    }

    /**
     * @throws CouldNotFindService
     */
    private function loadService(): void
    {
        if ($this->service->isNull()) {
            $this->service = FindService::byIdForTeam((string) $this->route('service'), $this->user()?->current_team_id);
        }

        if ($this->service->isNull()) {
            throw CouldNotFindService::notFound();
        }
    }
}
