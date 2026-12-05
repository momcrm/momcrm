<?php

declare(strict_types=1);

namespace App\AuditLog;

use App\AuditLog\Actions\RecordAudit;
use App\AuditLog\Contracts\Auditable;
use App\AuditLog\Contracts\CascadesOnDelete;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

/**
 * Records created, updated and deleted events of Auditable models.
 *
 * Only model events are seen: bulk query updates or deletes do not fire
 * them, so they leave no audit rows. Records the database deletes by a
 * cascading foreign key are recorded when their model lists them
 * (CascadesOnDelete).
 */
final class AuditObserver
{
    /**
     * What each model being deleted takes with it, read before the database
     * removes it and recorded once the deletion went through.
     *
     * @var WeakMap<Model, list<Model&Auditable>>|null
     */
    private static ?WeakMap $cascaded = null;

    public function created(Model&Auditable $model): void
    {
        RecordAudit::fromModel($model, AuditEventEnum::Created);
    }

    public function updated(Model&Auditable $model): void
    {
        RecordAudit::fromModel($model, AuditEventEnum::Updated);
    }

    public function deleting(Model&Auditable $model): void
    {
        if ($model instanceof CascadesOnDelete) {
            self::cascaded()[$model] = array_values(self::cascadedFrom($model));
        }
    }

    public function deleted(Model&Auditable $model): void
    {
        foreach (self::cascaded()[$model] ?? [] as $cascaded) {
            RecordAudit::fromModel($cascaded, AuditEventEnum::Deleted);
        }

        unset(self::cascaded()[$model]);

        RecordAudit::fromModel($model, AuditEventEnum::Deleted);
    }

    /**
     * Everything the database deletes with the model, the deepest first, each
     * once however many ways lead to it.
     *
     * @param  array<string, Model&Auditable>  $found
     * @return array<string, Model&Auditable>
     */
    private static function cascadedFrom(Model&CascadesOnDelete $model, array $found = []): array
    {
        foreach ($model->cascadesOnDeleteTo() as $class => $columns) {
            $children = $class::query()
                ->withoutGlobalScopes()
                ->whereAny((array) $columns, '=', $model->getKey())
                ->get();

            foreach ($children as $child) {
                $key = $child->getMorphClass().':'.Types::string($child->getKey());

                if (isset($found[$key])) {
                    continue;
                }

                // Claimed before its own cascade is read, so a record that leads back to it ends there.
                $found[$key] = $child;

                if ($child instanceof CascadesOnDelete) {
                    $found = self::cascadedFrom($child, $found);
                }

                unset($found[$key]);
                $found[$key] = $child;
            }
        }

        return $found;
    }

    /**
     * @return WeakMap<Model, list<Model&Auditable>>
     */
    private static function cascaded(): WeakMap
    {
        return self::$cascaded ??= new WeakMap;
    }
}
