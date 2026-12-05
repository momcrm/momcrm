<?php

declare(strict_types=1);

namespace App\AuditLog\Actions;

use App\AuditLog\AuditEventEnum;
use App\AuditLog\AuditLog;
use App\AuditLog\AuditLogEloquentModel;
use App\AuditLog\Contracts\Auditable;
use App\AuditLog\Contracts\AuditsHiddenChanges;
use App\Portal\PortalAccess;
use App\Portal\PortalAuth;
use App\Shared\MorphMapKeyEnum;
use App\Shared\RequestContext;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

final readonly class RecordAudit
{
    /**
     * Attributes never written to the audit log, on top of the model's $hidden.
     */
    private const array ALWAYS_EXCLUDED = ['created_at', 'updated_at'];

    /**
     * Stands in for the new value of a hidden attribute whose change is
     * recorded (AuditsHiddenChanges).
     */
    public const string CHANGED = '(changed)';

    public function __construct(
        private AuditLog $auditLog,
    ) {}

    public function __invoke(): AuditLog
    {
        $model = AuditLogEloquentModel::query()->create($this->auditLog->forDatabaseCreate());

        return AuditLog::fromEloquentModel($model);
    }

    public static function fromAuditLog(AuditLog $auditLog): AuditLog
    {
        return new self($auditLog)->handle();
    }

    /**
     * Record a change to an Auditable model, or someone viewing it (such as a
     * secret revealed), which records no values. Returns a null AuditLog when an
     * update only touched excluded attributes, e.g. the remember token.
     */
    public static function fromModel(Model&Auditable $model, AuditEventEnum $event): AuditLog
    {
        $excluded = array_values([...$model->getHidden(), ...self::ALWAYS_EXCLUDED]);

        [$oldValues, $newValues] = match ($event) {
            AuditEventEnum::Created => [null, Arr::except($model->getAttributes(), $excluded)],
            AuditEventEnum::Updated => self::changedValues($model, $excluded),
            AuditEventEnum::Deleted => [Arr::except($model->getAttributes(), $excluded), null],
            AuditEventEnum::Viewed => [null, null],
        };

        if ($event === AuditEventEnum::Updated && $newValues === []) {
            return AuditLog::new();
        }

        return self::record($model, $event, $oldValues, $newValues);
    }

    /**
     * Record a change to something a model holds outside its own row, such as
     * a group's members or a ticket's labels, which fires no model event.
     * Returns a null AuditLog when both sides are the same.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public static function ofValues(Model&Auditable $model, array $oldValues, array $newValues): AuditLog
    {
        if ($oldValues == $newValues) {
            return AuditLog::new();
        }

        return self::record($model, AuditEventEnum::Updated, $oldValues, $newValues);
    }

    /**
     * @param  array<array-key, mixed>|null  $oldValues
     * @param  array<array-key, mixed>|null  $newValues
     */
    private static function record(Model&Auditable $model, AuditEventEnum $event, ?array $oldValues, ?array $newValues): AuditLog
    {
        $key = Types::string($model->getKey());
        $teamId = $model->auditTeamId();

        // A deleted team's own row cannot reference it any more.
        if ($event === AuditEventEnum::Deleted && $teamId === $key) {
            $teamId = null;
        }

        [$userId, $contactId] = self::actor();

        return self::fromAuditLog(
            AuditLog::new()
                ->setTeamId($teamId)
                ->setUserId($userId)
                ->setContactId($contactId)
                ->setAuditableType(MorphMapKeyEnum::fromModel($model))
                ->setAuditableId($key)
                ->setEvent($event)
                ->setOldValues($oldValues)
                ->setNewValues($newValues)
                ->setRequestId(RequestContext::requestId())
                ->setIpAddress(RequestContext::ipAddress())
                ->setUserAgent(RequestContext::userAgent())
                ->setUrl(RequestContext::url()),
        );
    }

    public function handle(): AuditLog
    {
        return $this->__invoke();
    }

    public function execute(): AuditLog
    {
        return $this->__invoke();
    }

    /**
     * @param  array<int, string>  $excluded
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private static function changedValues(Model $model, array $excluded): array
    {
        $changes = $model->getChanges();
        $newValues = Types::stringKeyed(Arr::except($changes, $excluded));
        $oldValues = Types::stringKeyed(Arr::only($model->getRawOriginal(), array_keys($newValues)));

        if ($model instanceof AuditsHiddenChanges) {
            foreach (array_intersect($model->auditedWithoutValues(), array_keys($changes)) as $attribute) {
                $newValues[$attribute] = self::CHANGED;
            }
        }

        return [$oldValues, $newValues];
    }

    /**
     * Who is making the change, as a user id and a contact id. Staff: the
     * user. A customer's contact in the portal, who is not one of the team's
     * users: the contact. A staff member viewing the portal as a contact: both.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private static function actor(): array
    {
        if (! PortalAuth::isServingPortal()) {
            return [self::id(Auth::id()), null];
        }

        return [
            PortalAccess::isViewingAs() ? self::id(Auth::guard('web')->id()) : null,
            self::id(Auth::guard(PortalAuth::GUARD)->id()),
        ];
    }

    private static function id(int|string|null $id): ?string
    {
        return $id === null ? null : (string) $id;
    }
}
