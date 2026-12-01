<?php

namespace App\Services;

use App\Models\Material;
use App\Models\ProductionOrder;
use Illuminate\Validation\ValidationException;

/**
 * Mantém o estoque coerente com as ordens: liberar reserva material, produzir consome o estoque
 * e a reserva, e concluir ou cancelar devolve a reserva que sobrou.
 */
class StockMovement
{
    public function __construct(private MaterialRequirements $requirements) {}

    /** Chamar dentro de ProductionPlanning::change(), para que uma falha desfaça tudo. */
    public function apply(ProductionOrder $before, ProductionOrder $after): void
    {
        // Quantidade negativa (correção de apontamento) devolve o material ao estoque.
        $consumed = $this->requirements->need($after->product, $after->produced_quantity - $before->produced_quantity);
        $reservedBefore = $this->requirements->reservation($before);
        $reservedAfter = $this->requirements->reservation($after);
        $insufficient = [];

        foreach (Material::whereKey(array_keys($consumed))->get() as $material) {
            $used = $consumed[$material->id];
            $change = ($reservedAfter[$material->id] ?? 0) - ($reservedBefore[$material->id] ?? 0);

            if (round($used, 3) == 0 && round($change, 3) == 0) {
                continue;
            }

            $freeBefore = $material->freeQuantity();
            $material->stock_quantity = round($material->stock_quantity - $used, 3);
            $material->reserved_quantity = max(0, round($material->reserved_quantity + $change, 3));
            $material->stock_updated_at = now('America/Sao_Paulo')->toDateString();

            // Não pode usar material que não existe nem o reservado para outras ordens.
            if ($material->stock_quantity < 0 || $material->freeQuantity() < min(0, $freeBefore) - 0.0005) {
                $insufficient[] = $material->name;
            }

            $material->save();
        }

        if ($insufficient) {
            throw ValidationException::withMessages([
                'material' => 'Material insuficiente no estoque: '.implode(', ', $insufficient).'.',
            ]);
        }
    }
}
