<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionOrder extends Model
{
    /** Situações em que a ordem não recebe mais alterações. */
    public const CLOSED = ['concluida', 'cancelada'];

    protected $fillable = ['code', 'product_id', 'customer_order_id', 'production_resource_id', 'priority', 'planned_quantity', 'produced_quantity', 'issued_at', 'planned_start', 'planned_end', 'completed_at', 'status', 'notes', 'position', 'version'];

    protected function casts(): array
    {
        return [
            'planned_quantity' => 'integer',
            'produced_quantity' => 'integer',
            'product_id' => 'integer',
            'customer_order_id' => 'integer',
            'production_resource_id' => 'integer',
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

    public function resource(): BelongsTo
    {
        return $this->belongsTo(ProductionResource::class, 'production_resource_id');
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
