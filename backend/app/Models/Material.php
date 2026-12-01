<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = ['code', 'name', 'type', 'unit', 'lead_time_days', 'stock_quantity', 'reserved_quantity', 'minimum_stock', 'stock_updated_at'];

    protected function casts(): array
    {
        return [
            'lead_time_days' => 'integer',
            'stock_quantity' => 'float',
            'reserved_quantity' => 'float',
            'minimum_stock' => 'float',
        ];
    }

    /** Saldo livre para novas ordens. */
    public function freeQuantity(): float
    {
        return round($this->stock_quantity - $this->reserved_quantity, 3);
    }
}
