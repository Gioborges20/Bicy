<?php

namespace App\Services;

use App\Models\ProductionOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Avisos das ordens abertas: prazos, recursos parados, capacidade e material. */
class ProductionRestrictions
{
    public function __construct(private MaterialRequirements $requirements) {}

    /** Materiais e recursos indexados por id. Devolve as mensagens por id de ordem. */
    public function warnings(Collection $orders, Collection $materials, Collection $resources, string $today): array
    {
        $open = $orders->filter->isOpen();
        $load = $this->dailyLoad($open, $today);
        $warnings = [];

        foreach ($open as $order) {
            $messages = [];

            if ($order->planned_end < $today) {
                $messages[] = 'O término previsto já passou.';
            }

            if ($order->isForecastLate()) {
                $messages[] = 'Término previsto após a entrega do pedido.';
            }

            foreach (collect($order->steps)->pluck('resource_id')->unique() as $id) {
                $resource = $resources[$id];

                if ($resource->status !== 'disponivel') {
                    $messages[] = $resource->name.($resource->status === 'manutencao' ? ' está em manutenção.' : ' está inativo.');
                }

                $peak = 0;
                foreach ($load[$id] ?? [] as $date => $hours) {
                    if ($date >= $order->planned_start && $date <= $order->planned_end) {
                        $peak = max($peak, $hours);
                    }
                }

                if ($peak > $resource->hours_per_day + 0.001) {
                    $messages[] = sprintf('Capacidade excedida em %s: %s h/dia para %s h disponíveis.',
                        $resource->name, $this->number($peak), $this->number($resource->hours_per_day));
                }
            }

            if ($order->status === 'planejada') {
                $missing = $this->requirements->missing($order->product, $order->remainingQuantity(), $materials);

                if ($missing) {
                    $messages[] = 'Falta de material: '.implode(', ', $missing).'.';
                }
            }

            $warnings[$order->id] = $messages;
        }

        return $warnings;
    }

    /**
     * Horas por recurso e por dia, somando todas as ordens abertas.
     */
    private function dailyLoad(Collection $orders, string $today): array
    {
        $load = [];

        foreach ($orders as $order) {
            /** @var ProductionOrder $order */
            if ($order->planned_end < $today) {
                continue;
            }

            $day = CarbonImmutable::parse(max($order->planned_start, $today));
            $end = CarbonImmutable::parse($order->planned_end);
            $days = (int) $day->diffInDays($end) + 1;

            for (; $day <= $end; $day = $day->addDay()) {
                foreach ($order->steps as $step) {
                    $hours = $order->remainingQuantity() * $step['unit_time_min'] / 60 / $days;
                    $date = $day->toDateString();
                    $load[$step['resource_id']][$date] = ($load[$step['resource_id']][$date] ?? 0) + $hours;
                }
            }
        }

        return $load;
    }

    private function number(float $value): string
    {
        return str_replace('.', ',', (string) round($value, 1));
    }
}
