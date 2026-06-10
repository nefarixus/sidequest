<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

/** PostgreSQL boolean literal for DB::table insert/update (EMULATE_PREPARES иначе шлёт 0/1). */
class PgBool
{
    public static function raw(bool $value): Expression
    {
        return DB::raw($value ? 'true' : 'false');
    }
}
