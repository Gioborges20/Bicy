<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerOrder extends Model
{
    protected $fillable = ['code', 'customer', 'product_id', 'quantity', 'ordered_at', 'due_date', 'priority', 'status'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'product_id' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productionOrders(): HasMany
    {
        return $this->hasMany(ProductionOrder::class)->orderBy('position')->orderBy('id');
    }

    /** Pedidos que ainda podem receber produção. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['pendente', 'em_producao']);
    }

    public function remainingQuantity(): int
    {
        $produced = $this->productionOrders->where('status', '!=', 'cancelada')->sum('produced_quantity');

        return max(0, $this->quantity - $produced);
    }

    /** Avança a situação do pedido conforme a produção. Nunca volta atrás nem reabre cancelado. */
    public function syncStatus(): void
    {
        if (! in_array($this->status, ['pendente', 'em_producao'], true)) {
            return;
        }

        $orders = $this->productionOrders()->get();

        if ($orders->where('status', 'concluida')->sum('produced_quantity') >= $this->quantity) {
            $this->update(['status' => 'atendido']);
        } elseif ($orders->whereIn('status', ['em_producao', 'concluida'])->isNotEmpty()) {
            $this->update(['status' => 'em_producao']);
        }
    }
}
