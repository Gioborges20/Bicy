<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionOrder extends Model
{
    protected $fillable = ['customer_order_id', 'production_resource_id', 'planned_quantity', 'produced_quantity', 'planned_start', 'planned_end', 'position', 'version'];

    protected function casts(): array
    {
        return [
            'planned_quantity' => 'integer',
            'produced_quantity' => 'integer',
            'production_resource_id' => 'integer',
            'position' => 'integer',
            'version' => 'integer',
        ];
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(ProductionResource::class, 'production_resource_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereColumn('produced_quantity', '<', 'planned_quantity');
    }

    public function scopeScheduledBetween(Builder $query, string $start, string $end): Builder
    {
        return $query->where('planned_start', '<=', $end)->where('planned_end', '>=', $start);
    }

    public function code(): string
    {
        return 'OP-'.($this->id + 202);
    }

    public function status(string $today): string
    {
        if ($this->produced_quantity >= $this->planned_quantity) {
            return 'Concluída';
        }

        if ($this->customerOrder->due_date < $today || $this->planned_end < $today) {
            return 'Atrasada';
        }

        return $this->produced_quantity > 0 ? 'Em andamento' : 'Planejada';
    }
}
