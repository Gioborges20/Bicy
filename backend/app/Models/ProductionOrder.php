<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionOrder extends Model
{
    /** Situações em que a ordem não recebe mais alterações. */
    public const CLOSED = ['concluida', 'cancelada'];

    protected $fillable = ['code', 'product_id', 'customer_order_id', 'steps', 'priority', 'planned_quantity', 'produced_quantity', 'issued_at', 'planned_start', 'planned_end', 'completed_at', 'status', 'notes', 'position', 'version'];

    protected function casts(): array
    {
        return [
            'planned_quantity' => 'integer',
            'produced_quantity' => 'integer',
            'product_id' => 'integer',
            'customer_order_id' => 'integer',
            'steps' => 'array',
            'position' => 'integer',
            'version' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', self::CLOSED);
    }

    public function scopeScheduledBetween(Builder $query, string $start, string $end): Builder
    {
        return $query->where('planned_start', '<=', $end)->where('planned_end', '>=', $start);
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, self::CLOSED, true);
    }

    public function remainingQuantity(): int
    {
        return max(0, $this->planned_quantity - $this->produced_quantity);
    }

    /** Ordem aberta com término previsto depois da entrega do pedido. */
    public function isForecastLate(): bool
    {
        $due = $this->customerOrder?->due_date;

        return $this->isOpen() && $due !== null && $this->planned_end > $due;
    }

    /** Etapas de uma nova ordem, copiadas do roteiro do produto. */
    public static function stepsFromRoute(Product $product): array
    {
        return $product->routeSteps->map(fn (ProductRouteStep $step) => [
            'sequence' => $step->sequence,
            'resource_id' => $step->production_resource_id,
            'unit_time_min' => $step->unit_time_min,
        ])->all();
    }

    public static function nextCode(): string
    {
        return sprintf('OP-%04d', (int) substr((string) static::max('code'), 3) + 1);
    }

    /** Situação exibida: a gravada, ou "Atrasada" quando uma ordem aberta passou do prazo. */
    public function displayStatus(string $today): string
    {
        $due = $this->customerOrder?->due_date;

        if ($this->isOpen() && ($this->planned_end < $today || ($due !== null && $due < $today))) {
            return 'Atrasada';
        }

        return [
            'planejada' => 'Planejada',
            'liberada' => 'Liberada',
            'em_producao' => 'Em andamento',
            'concluida' => 'Concluída',
            'cancelada' => 'Cancelada',
        ][$this->status];
    }
}
