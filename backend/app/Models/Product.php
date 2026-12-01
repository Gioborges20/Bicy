<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['code', 'name', 'unit', 'min_lot', 'active', 'production_line_id'];

    protected function casts(): array
    {
        return ['min_lot' => 'integer', 'active' => 'boolean', 'production_line_id' => 'integer'];
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class)->withPivot('quantity_per_unit', 'loss_percent')->orderBy('name');
    }

    public function routeSteps(): HasMany
    {
        return $this->hasMany(ProductRouteStep::class)->orderBy('sequence');
    }
}
