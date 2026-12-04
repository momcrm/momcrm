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
use App\Record\Record;
use App\Record\RecordEloquentModel;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Links a record from the other end of a record link, or takes the link
 * away: on a vehicle, adds a ticket to its "Repairs" by making the vehicle
 * that ticket's "Vehicle". What changes is the record the field is on
 * (`record`), so that is the record the person must be allowed to change.
 * A record already linked elsewhere through the field moves here.
 */
final class LinkRecordFormRequest extends FormRequest
{
    public CustomField $field;

    private ?Model $holder = null;

    private CustomObject $object;

    public function __construct()
    {
        parent::__construct();

        $this->field = CustomField::new();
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
        $this->holder = $this->object->isNull() ? null : RecordEloquentModel::query()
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
            'record' => ['required', 'uuid'],
            'linked' => ['required', ...array_slice(CustomFieldTypeEnum::valueRules($this->field, $this->teamId())[''], 1)],
            'attach' => ['required', 'boolean'],
        ];
    }

    public function process(): JsonResponse
    {
        $holder = $this->holder ?? throw CouldNotFindCustomField::notFound();
        $id = $this->field->getId()->toString();
        $linked = $this->string('linked')->toString();
        $held = $holder->getAttribute('custom_fields');
        $values = is_array($held) ? Types::stringKeyed($held) : [];
        $before = $values[$id] ?? null;

        if ($this->boolean('attach')) {
            $values[$id] = $linked;
        } elseif ($before === $linked) {
            unset($values[$id]);
        }

        if (($values[$id] ?? null) !== $before) {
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

        return response()->json([
            'group' => FindLinkedRecords::throughField($this->field, $this->teamId(), $this->userId(), $linked),
        ]);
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
