<?php

namespace App\Models;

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

    public static function nextCode(): string
    {
        return sprintf('PED-%04d', (int) substr((string) static::max('code'), 4) + 1);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pendente', 'em_producao'], true);
    }

    public function remainingQuantity(): int
    {
        $produced = $this->productionOrders->where('status', '!=', 'cancelada')->sum('produced_quantity');

        return max(0, $this->quantity - $produced);
    }

    /** Avança a situação do pedido conforme a produção. Nunca volta atrás nem reabre cancelado. */
    public function syncStatus(): void
    {
        if (! $this->isOpen()) {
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
