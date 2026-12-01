<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionOrder;
use Illuminate\Support\Collection;

/**
 * Cálculo de necessidades.
 *
 * Ordens liberadas ou em produção já têm o material reservado no estoque. Por isso a necessidade
 * a atender soma apenas as ordens planejadas e o saldo dos pedidos que ainda não tem ordem aberta,
 * e é comparada com o saldo livre (disponível - reservado). Assim nada é contado duas vezes.
 */
class MaterialRequirements
{
    /** Quantidade × consumo por unidade × (1 + perda / 100), por id de material. */
    public function need(Product $product, int $quantity): array
    {
        $need = [];

        foreach ($product->materials as $material) {
            $need[$material->id] = round($quantity * (float) $material->pivot->quantity_per_unit
                * (1 + (float) $material->pivot->loss_percent / 100), 3);
        }

        return $need;
    }

    /** Material que a ordem mantém reservado. */
    public function reservation(ProductionOrder $order): array
    {
        return in_array($order->status, ['liberada', 'em_producao'], true)
            ? $this->need($order->product, $order->remainingQuantity())
            : [];
    }

    /** Saldo do pedido ainda sem ordem aberta. */
    public function unplanned(CustomerOrder $request): int
    {
        $inOrders = $request->productionOrders->filter->isOpen()->sum(fn (ProductionOrder $order) => $order->remainingQuantity());

        return max(0, $request->remainingQuantity() - $inOrders);
    }

    /** Materiais cujo saldo livre não cobre a quantidade. Recebe os materiais indexados por id. */
    public function missing(Product $product, int $quantity, Collection $materials): array
    {
        return collect($this->need($product, $quantity))
            ->filter(fn (float $amount, int $id) => $amount > $materials[$id]->freeQuantity() + 0.0005)
            ->keys()->map(fn (int $id) => $materials[$id]->name)->values()->all();
    }

    /** Situação de atendimento de um pedido aberto, avaliado isoladamente. */
    public function availability(CustomerOrder $request, Collection $materials): ?array
    {
        if (! $request->isOpen() || $request->remainingQuantity() === 0) {
            return null;
        }

        $unreserved = $this->unplanned($request) + $request->productionOrders
            ->where('status', 'planejada')
            ->sum(fn (ProductionOrder $order) => $order->remainingQuantity());

        if ($unreserved === 0) {
            return ['status' => 'Material reservado', 'missing' => []];
        }

        $missing = $this->missing($request->product, $unreserved, $materials);

        return ['status' => $missing ? 'Falta de material' : 'Atendível', 'missing' => $missing];
    }

    public function calculate(Collection $requests, Collection $orders, Collection $materials): array
    {
        $demand = [];
        $add = function (Product $product, int $quantity) use (&$demand) {
            foreach ($this->need($product, $quantity) as $id => $amount) {
                $demand[$id] = ($demand[$id] ?? 0) + $amount;
            }
        };

        foreach ($orders->where('status', 'planejada') as $order) {
            $add($order->product, $order->remainingQuantity());
        }

        foreach ($requests->filter->isOpen() as $request) {
            $add($request->product, $this->unplanned($request));
        }

        return $materials->map(function (Material $material) use ($demand) {
            $required = round($demand[$material->id] ?? 0, 3);
            $shortage = max(0, round($required - $material->freeQuantity(), 3));
            $belowMinimum = $material->stock_quantity < $material->minimum_stock;

            return [
                ...$material->only(['id', 'code', 'name', 'type', 'unit', 'lead_time_days', 'stock_quantity', 'reserved_quantity', 'minimum_stock', 'stock_updated_at']),
                'free_quantity' => $material->freeQuantity(),
                'required_quantity' => $required,
                'shortage' => $shortage,
                'below_minimum' => $belowMinimum,
                'status' => $shortage > 0 ? 'Com falta' : ($belowMinimum ? 'Abaixo do mínimo' : 'Suficiente'),
            ];
        })->values()->all();
    }
}
