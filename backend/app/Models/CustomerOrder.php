<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerOrder extends Model
{
    protected $fillable = ['code', 'customer', 'product_id', 'quantity', 'due_date'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productionOrder(): HasOne
    {
        return $this->hasOne(ProductionOrder::class);
    }

    public function remainingQuantity(): int
    {
        return max(0, $this->quantity - ($this->productionOrder?->produced_quantity ?? 0));
    }
}
