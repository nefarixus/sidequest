<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PostgresSequenceService
{
    /**
     * После импорта дампа с явными id PostgreSQL-sequences отстают → duplicate key на insert.
     * Выставляет next value = MAX(id) + 1 для всех serial/identity колонок в public.
     *
     * @return list<string> human-readable lines per fixed sequence
     */
    public static function fixAll(): array
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return [];
        }

        $sequences = DB::select("
            SELECT
                c.relname AS table_name,
                a.attname AS column_name,
                pg_get_serial_sequence(
                    quote_ident(n.nspname) || '.' || quote_ident(c.relname),
                    a.attname
                ) AS sequence_name
            FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid
            WHERE c.relkind = 'r'
              AND n.nspname = 'public'
              AND a.attnum > 0
              AND NOT a.attisdropped
              AND pg_get_serial_sequence(
                    quote_ident(n.nspname) || '.' || quote_ident(c.relname),
                    a.attname
                  ) IS NOT NULL
            ORDER BY c.relname, a.attname
        ");

        $fixed = [];

        foreach ($sequences as $row) {
            $table = $row->table_name;
            $column = $row->column_name;
            $sequence = $row->sequence_name;

            $maxRow = DB::selectOne(
                'SELECT COALESCE(MAX("' . str_replace('"', '""', $column) . '"), 0) AS max_id FROM "' . str_replace('"', '""', $table) . '"'
            );

            $nextVal = (int) ($maxRow->max_id ?? 0) + 1;

            DB::selectOne('SELECT setval(?::regclass, ?, false) AS applied', [$sequence, $nextVal]);

            $fixed[] = "{$table}.{$column}: next {$nextVal} (seq {$sequence})";
        }

        return $fixed;
    }

    /**
     * Повтор insert после sync sequences (duplicate key id=1 на Supabase после дампа).
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public static function runWithSequenceRetry(callable $callback)
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (!str_contains($msg, 'duplicate key') && !str_contains($msg, '23505')) {
                throw $e;
            }
            self::fixAll();
            return $callback();
        }
    }
}
