<?php

declare(strict_types=1);

namespace App\CustomField\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomField\Exceptions\CouldNotFindCustomField;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\CustomObject;
use App\Record\Actions\CreateRecord;
use App\Record\Actions\DeleteRecord;
use App\Record\Record;
use App\Record\RecordAccess;
use App\Record\RecordEloquentModel;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Links a record from the other end of a record link, or takes the link
 * away: on a vehicle, adds a ticket to its "Repairs" by making the vehicle
 * that ticket's "Vehicle". What changes is the record the field is on
 * (`record`), so that is the record the person must be allowed to change.
 * A record already linked elsewhere through the field moves here.
 *
 * Through a junction object the link is many-to-many: on a vehicle, adding
 * a driver adds an assignment naming both, and removing the driver deletes
 * it. `record` is then the driver, and the person must be allowed to add or
 * delete assignments.
 */
final class LinkRecordFormRequest extends FormRequest
{
    public CustomField $field;

    /** The link the other end skips through to, when the field is on a junction object. */
    private CustomField $far;

    private ?Model $holder = null;

    private CustomObject $object;

    public function __construct()
    {
        parent::__construct();

        $this->field = CustomField::new();
        $this->far = CustomField::new();
        $this->object = CustomObject::new();
    }

    /**
     * @throws CouldNotFindCustomField
     */
    public function authorize(): Response
    {
        $teamId = $this->teamId();
        $this->field = FindCustomField::byIdForTeam((string) $this->route('customField'), $teamId);

        if ($this->field->getRelation()->isNull() || $this->field->isArchived()) {
            throw CouldNotFindCustomField::notFound();
        }

        $standard = $this->field->getTarget()->toEnum()->standardObject();
        $recordId = $this->string('record')->toString();

        if ($standard !== null) {
            $this->holder = $standard->visibleQuery($teamId, $this->userId())->find($recordId);

            return $this->holder === null
                ? throw CouldNotFindCustomField::notFound()
                : Gate::authorize('update', $standard->data($this->holder));
        }

        $this->object = FindCustomObject::listForTeam($teamId)
            ->first(fn (CustomObject $object): bool => $this->field->getObjectId()->equalsTo($object->getId()->toString()));

        if ($this->object->isNull()) {
            throw CouldNotFindCustomField::notFound();
        }

        $this->far = FindCustomField::junctionTarget($this->field);

        if ($this->far->isNotNull()) {
            return $this->boolean('attach')
                ? Gate::authorize('create', [Record::class, RecordAccess::blank($this->object)])
                : Gate::authorize('delete', RecordAccess::blank($this->object));
        }

        $this->holder = RecordEloquentModel::query()
            ->withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('object_id', $this->object->getId()->toString())
            ->find($recordId);

        return $this->holder === null
            ? throw CouldNotFindCustomField::notFound()
            : Gate::authorize('update', Record::fromEloquentModel($this->holder));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'record' => ['required', 'uuid', ...($this->far->isNotNull() ? array_slice(CustomFieldTypeEnum::valueRules($this->far, $this->teamId())[''], 2) : [])],
            'linked' => ['required', ...array_slice(CustomFieldTypeEnum::valueRules($this->field, $this->teamId())[''], 1)],
            'attach' => ['required', 'boolean'],
        ];
    }

    public function process(): JsonResponse
    {
        $linked = $this->string('linked')->toString();

        if ($this->far->isNotNull()) {
            $this->throughJunction($linked, $this->string('record')->toString());
        } else {
            $this->direct($linked);
        }

        return response()->json([
            'group' => FindLinkedRecords::throughField($this->field, $this->teamId(), $this->userId(), $linked),
        ]);
    }

    /**
     * Sets or clears the field on the record it is on.
     *
     * @throws CouldNotFindCustomField
     */
    private function direct(string $linked): void
    {
        $holder = $this->holder ?? throw CouldNotFindCustomField::notFound();
        $id = $this->field->getId()->toString();
        $held = $holder->getAttribute('custom_fields');
        $values = is_array($held) ? Types::stringKeyed($held) : [];
        $before = $values[$id] ?? null;

        if ($this->boolean('attach')) {
            $values[$id] = $linked;
        } elseif ($before === $linked) {
            unset($values[$id]);
        }

        if (($values[$id] ?? null) === $before) {
            return;
        }

        $holder->setAttribute('custom_fields', $values);
        $holder->save();

        if ($holder instanceof RecordEloquentModel) {
            RecordActivity::for(
                type: ActivityTypeEnum::RecordUpdated,
                userId: $this->userId(),
                teamId: $this->teamId(),
                subject: $holder,
                details: ['name' => $holder->name, 'object' => $this->object->getName()->toString(), 'fields' => [$this->field->getName()->toString()]],
            );
        }
    }

    /**
     * Adds the junction record that names both records, unless there is one
     * already, or deletes every one that does.
     */
    private function throughJunction(string $near, string $far): void
    {
        $teamId = $this->teamId();
        $existing = FindLinkedRecords::junctions($this->field, $this->far, $teamId, $near, $far);

        if (! $this->boolean('attach')) {
            foreach ($existing as $junction) {
                DeleteRecord::fromRecord($junction);
            }

            return;
        }

        if ($existing->count() > 0) {
            return;
        }

        $nearName = $this->field->getRelation()->toEnum()->names($teamId, [$near], $this->field->getRelationObjectId()->toNullableString())[$near] ?? '';
        $farName = $this->far->getRelation()->toEnum()->names($teamId, [$far], $this->far->getRelationObjectId()->toNullableString())[$far] ?? '';

        $record = CreateRecord::fromRecord(
            RecordAccess::blank($this->object)
                ->setName(Str::limit("{$nearName} – {$farName}", 250))
                ->setCustomFields([$this->field->getId()->toString() => $near, $this->far->getId()->toString() => $far])
                ->setCreatedById($this->userId()),
        );

        RecordActivity::for(
            type: ActivityTypeEnum::RecordCreated,
            userId: $this->userId(),
            teamId: $teamId,
            subject: RecordEloquentModel::query()->withoutGlobalScopes()->findOrFail($record->getId()->toString()),
            details: ['name' => $record->getName()->toString(), 'object' => $this->object->getName()->toString()],
        );
    }

    private function teamId(): string
    {
        return (string) $this->user()?->current_team_id;
    }

    private function userId(): string
    {
        return (string) $this->user()?->id;
    }
}
