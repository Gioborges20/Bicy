<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

class ProductionPlanning
{
    public function change(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback) {
            // Writing this row serializes edits and queue changes, including on SQLite.
            DB::table('production_sequence')->where('id', 1)->increment('revision');

            return $callback();
        }, 3);
    }
}
