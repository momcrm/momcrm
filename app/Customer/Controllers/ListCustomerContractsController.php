<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Attachment\Actions\FindAttachment;
use App\Attachment\Attachment;
use App\Contract\Actions\FindContract;
use App\Contract\Contract;
use App\Contract\ContractStatusEnum;
use App\Contract\ContractTypeEnum;
use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Shared\MorphMapKeyEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's contracts tab, with each contract's documents.
 */
final class ListCustomerContractsController
{
    /**
     * @throws CouldNotFindCustomer
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);
        $status = ContractStatusEnum::tryFrom($request->string('status')->toString());
        $type = ContractTypeEnum::tryFrom($request->string('type')->toString());
        $sort = in_array($request->string('sort')->toString(), FindContract::SORTS, true) ? $request->string('sort')->toString() : 'title';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        $contracts = array_values(FindContract::forCustomer($workspace->customerId(), $workspace->teamId, $status, $type, $sort, $direction)->all());
        $openId = Str::isUuid($request->string('contract')->toString()) ? $request->string('contract')->toString() : null;
        $opened = $this->openedOutsideTheList($openId, $contracts, $workspace);
        $shown = $opened === null ? $contracts : [...$contracts, $opened];
        $ids = array_map(fn (Contract $contract): string => $contract->getId()->toString(), $shown);

        $documents = FindAttachment::forAttachables(MorphMapKeyEnum::Contract, $ids);
        $linked = FindLinkedRecords::toMany($workspace->teamId, (string) $request->user()?->id, CustomFieldRelationEnum::Contract, $ids);
        $row = fn (Contract $contract): array => [
            ...$contract->toSummary(),
            'documents' => ($documents[$contract->getId()->toString()] ?? null)
                ?->map(fn (Attachment $attachment): array => FindAttachment::listItem($attachment))
                ->values()
                ->all() ?? [],
            'linked_records' => $linked[$contract->getId()->toString()] ?? [],
        ];

        return Inertia::render('customers/workspace/contracts', [
            ...$workspace->props($request),
            'contracts' => array_map($row, $contracts),
            'opened' => $opened === null ? null : $row($opened),
            'customFieldLabels' => CustomFieldRelationLabels::for(
                $workspace->teamId,
                CustomFieldTargetEnum::Contract,
                ...array_map(fn (Contract $contract): array => $contract->getCustomFields()->toValues(), $shown),
            ),
            'open' => $openId,
            'filters' => ['status' => $status?->value, 'type' => $type?->value, 'sort' => $sort, 'direction' => $direction],
            'types' => ContractTypeEnum::options(),
            'statuses' => ContractStatusEnum::options(),
            'contractCan' => AccessAbilities::for($request->user(), AccessResourceEnum::Contract),
            'documentCan' => AccessAbilities::for($request->user(), AccessResourceEnum::Attachment),
        ]);
    }

    /**
     * The contract the query names when the filters leave it out of the
     * list, such as one just added that does not match them, so it still
     * opens. Null when it is listed, or is not one of this customer's.
     *
     * @param  array<int, Contract>  $contracts
     */
    private function openedOutsideTheList(?string $openId, array $contracts, CustomerWorkspace $workspace): ?Contract
    {
        if ($openId === null) {
            return null;
        }

        foreach ($contracts as $contract) {
            if ($contract->getId()->equalsTo($openId)) {
                return null;
            }
        }

        $contract = FindContract::byIdForTeam($openId, $workspace->teamId);

        return $contract->getId()->isNotNull() && $contract->getCustomerId()->equalsTo($workspace->customerId()) ? $contract : null;
    }
}
