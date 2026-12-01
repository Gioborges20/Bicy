<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionResource extends Model
{
    protected $fillable = ['code', 'name', 'type', 'hours_per_day', 'status'];

    protected function casts(): array
    {
        return ['hours_per_day' => 'float'];
    }
}
