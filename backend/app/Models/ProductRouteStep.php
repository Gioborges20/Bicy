<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductRouteStep extends Model
{
    public $timestamps = false;

    protected $fillable = ['sequence', 'production_resource_id', 'unit_time_min'];

    protected function casts(): array
    {
        return ['sequence' => 'integer', 'production_resource_id' => 'integer', 'unit_time_min' => 'float'];
    }
}
