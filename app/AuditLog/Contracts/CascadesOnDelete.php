<?php

declare(strict_types=1);

namespace App\AuditLog\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * An Auditable model whose deletion takes other records with it, through
 * foreign keys that cascade. The database removes those without a model
 * event, so App\AuditLog\AuditObserver records each of them from this list.
 */
interface CascadesOnDelete
{
    /**
     * The models deleted along with this one, each with its column (or
     * columns) holding this record's id.
     *
     * @return array<class-string<Model&Auditable>, string|list<string>>
     */
    public function cascadesOnDeleteTo(): array;
}
