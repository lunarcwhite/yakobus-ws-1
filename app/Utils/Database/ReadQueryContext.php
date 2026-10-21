<?php

namespace App\Utils\Database;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

/** Request-local facts only. Writes invalidate values; DDL also invalidates metadata. */
class ReadQueryContext
{
    private ?object $request = null;

    private array $metadata = [];

    private array $values = [];

    private function key(Connection $connection, string $key): string
    {
        $request = app('request');
        if ($request !== $this->request) {
            $this->request = $request;
            $this->metadata = [];
            $this->values = [];
        }

        return serialize([$connection->getName(), $connection->getDatabaseName(),
            spl_object_id($connection->getPdo()), $key]);
    }

    public function hasTable(string $table, ?Connection $connection = null): bool
    {
        $connection ??= DB::connection();
        $key = $this->key($connection, 'table:'.$table);

        return $this->metadata[$key] ??= $connection->getSchemaBuilder()->hasTable($table);
    }

    public function hasColumn(string $table, string $column, ?Connection $connection = null): bool
    {
        $connection ??= DB::connection();
        $key = $this->key($connection, 'columns:'.$table);
        $columns = $this->metadata[$key] ??= array_map('strtolower', $connection->getSchemaBuilder()->getColumnListing($table));

        return in_array(strtolower($column), $columns, true);
    }

    public function remember(Connection $connection, string $name, Closure $calculate): mixed
    {
        $key = $this->key($connection, $name);
        if (! array_key_exists($key, $this->values)) {
            $this->values[$key] = $calculate();
        }

        return $this->values[$key];
    }

    public function invalidate(QueryExecuted $query): void
    {
        if (preg_match('/^\s*(create|alter|drop|truncate|rename|attach|detach)\b/i', $query->sql)) {
            $this->metadata = [];
            $this->values = [];
        } elseif (preg_match('/^\s*(insert|update|delete|replace|merge)\b/i', $query->sql)) {
            $this->values = [];
            // SQLite's dropAllTables writes its catalog instead of issuing DROP TABLE.
            if (preg_match('/\bsqlite_(master|schema)\b/i', $query->sql)) {
                $this->metadata = [];
            }
        }
    }

    public function clear(): void
    {
        $this->metadata = [];
        $this->values = [];
    }
}
