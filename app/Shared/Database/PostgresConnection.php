<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Database\PostgresConnection as BasePostgresConnection;

/**
 * The connection to MomCRM's database, which writes its queries with
 * {@see PostgresQueryGrammar}.
 */
final class PostgresConnection extends BasePostgresConnection
{
    protected function getDefaultQueryGrammar(): PostgresQueryGrammar
    {
        return new PostgresQueryGrammar($this);
    }
}
