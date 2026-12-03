<?php

declare(strict_types=1);

namespace App\Contract\FormRequests;

use App\Attachment\Actions\CreateAttachment;
use App\Attachment\Attachment;
use App\Attachment\AttachmentValidationRules;
use App\Contract\Actions\CreateContract;
use App\Contract\Contract;
use App\Contract\ContractEloquentModel;
use App\Contract\ContractsTab;
use App\Contract\ContractValidationRules;
use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Throwable;

/**
 * Adds a contract to a customer, with any documents, such as the signed copy,
 * sent along with it. All or nothing: a document that can't be stored leaves
 * no contract behind.
 */
final class StoreContractFormRequest extends FormRequest
{
    public Customer $customer;

    public function __construct()
    {
        parent::__construct();

        $this->customer = Customer::new();
    }

    /**
     * @throws CouldNotFindCustomer
     */
    public function authorize(): Response
    {
        $this->customer = FindCustomer::byIdForTeam((string) $this->route('customer'), $this->user()?->current_team_id);

        if ($this->customer->isNull()) {
            throw CouldNotFindCustomer::notFound();
        }

        if ($this->hasFile(AttachmentValidationRules::FILES)) {
            Gate::authorize('create', Attachment::class);
        }

        return Gate::authorize('create', Contract::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $fileRules = AttachmentValidationRules::rules();

        return [
            ...ContractValidationRules::for($this),
            ...CustomFieldValueRules::for($this->customer->getTeamId()->toString(), CustomFieldTargetEnum::Contract),
            AttachmentValidationRules::FILES => ['sometimes', ...array_values(array_diff($fileRules[AttachmentValidationRules::FILES], ['required', 'min:1']))],
            AttachmentValidationRules::FILES.'.*' => $fileRules[AttachmentValidationRules::FILES.'.*'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...ContractValidationRules::messages(),
            ...AttachmentValidationRules::messages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CustomFieldValueRules::attributes($this->customer->getTeamId()->toString(), CustomFieldTargetEnum::Contract);
    }

    public function process(): RedirectResponse
    {
        $validated = $this->validated();
        /** @var array<int, UploadedFile> $files */
        $files = $this->file(AttachmentValidationRules::FILES, []);
        $storedPaths = [];

        try {
            $contract = DB::transaction(function () use ($validated, $files, &$storedPaths): Contract {
                $contract = CreateContract::fromContract(Contract::new()
                    ->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, [CustomFieldValues::getNameForValidation(), AttachmentValidationRules::FILES])))
                    ->setCustomFields(CustomFieldValueRules::merge($this->customer->getTeamId()->toString(), CustomFieldTargetEnum::Contract, new CustomFieldValues(null), $validated[CustomFieldValues::getNameForValidation()] ?? []))
                    ->setTeamId($this->customer->getTeamId())
                    ->setCustomerId($this->customer->getId()));

                if ($files !== []) {
                    $model = ContractEloquentModel::query()->withoutGlobalScopes()->findOrFail($contract->getId()->toString());

                    foreach ($files as $file) {
                        $storedPaths[] = CreateAttachment::for($file, $model, (string) $this->user()?->id)->getPath()->toString();
                    }
                }

                return $contract;
            });
        } catch (Throwable $exception) {
            // The rollback takes back the contract and its attachment rows,
            // but not the files already written, which nothing points at now.
            Storage::disk(CreateAttachment::disk())->delete($storedPaths);

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':title added.', ['title' => $contract->getTitle()->toString()])]);

        return redirect()->to(ContractsTab::returnTo($this->customer->getId()->toString(), $contract->getId()->toString()));
    }
}
