<?php

declare(strict_types=1);

namespace App\CustomObject\Actions;

use App\AccessRule\Actions\PruneDeletedRecordsFromAccessRules;
use App\CustomField\Actions\RemoveCustomFieldDestination;
use App\CustomObject\CustomObject;
use App\CustomObject\CustomObjectEloquentModel;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an object for good, with its records and the links that point
 * only at it, and tidies the access rule conditions that named it. A link
 * that can also point at other kinds of record stays, without this one.
 */
final readonly class DeleteCustomObject
{
    public function __construct(
        private CustomObject $object,
    ) {}

    public function __invoke(): void
    {
        DB::transaction(function (): void {
            RemoveCustomFieldDestination::forObject($this->object->getTeamId()->toString(), $this->object->getId()->toString());

            CustomObjectEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->object->getId()->toString())->delete();
        });

        FindCustomObject::forget($this->object->getTeamId()->toString());
        PruneDeletedRecordsFromAccessRules::forTeam($this->object->getTeamId()->toString());
    }

    public static function fromCustomObject(CustomObject $object): void
    {
        new self($object)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
