<?php

namespace Database\Seeders;

use App\Models\CustomerOrder;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\ProductionResource;
use App\Services\ProductionPlanning;
use Illuminate\Database\Seeder;

class PlanningDemoSeeder extends Seeder
{
    public function run(ProductionPlanning $planning): void
    {
        $planning->change(function () {
            $today = now('America/Sao_Paulo')->startOfDay();
            $date = fn (int $offset) => $today->copy()->addDays($offset)->toDateString();

            $materials = [];
            foreach ([
                'SEL' => ['Selim', 18],
                'COR' => ['Corrente', 120],
                'P29' => ['Pneu aro 29', 30],
                'P16' => ['Pneu aro 16', 100],
                'P26' => ['Pneu aro 26', 70],
                'P700' => ['Pneu 700', 10],
            ] as $code => [$name, $stock]) {
                $materials[$code] = Material::firstOrCreate(['code' => $code], [
                    'name' => $name, 'stock_quantity' => $stock,
                ]);
            }

            $products = [];
            foreach ([
                'MTB29' => ['Bike MTB Aro 29', 'P29'],
                'INF16' => ['Bike Infantil Aro 16', 'P16'],
                'URB26' => ['Bike Urbana Aro 26', 'P26'],
                'SPD700' => ['Bike Speed 700', 'P700'],
            ] as $code => [$name, $tire]) {
                $product = Product::firstOrCreate(['code' => $code], ['name' => $name]);
                $products[$code] = $product;

                if ($product->wasRecentlyCreated) {
                    $product->materials()->attach([
                        $materials['SEL']->id => ['quantity_per_unit' => 1],
                        $materials['COR']->id => ['quantity_per_unit' => 1],
                        $materials[$tire]->id => ['quantity_per_unit' => 2],
                    ]);
                }
            }

            $resources = [];
            foreach (['LA' => 'Linha A', 'LB' => 'Linha B', 'M1' => 'Montagem 1', 'M2' => 'Montagem 2'] as $code => $name) {
                $resources[$code] = ProductionResource::firstOrCreate(['code' => $code], ['name' => $name]);
            }

            foreach ([
                ['PC-301', 'Pedal Sul', 'MTB29', 14, 5, null],
                ['PC-302', 'Ciclo Vale', 'INF16', 12, 7, ['LA', 1, 4, 0]],
                ['PC-303', 'Bike Center', 'URB26', 15, 8, ['LB', -2, 5, 6]],
                ['PC-304', 'Rota Urbana', 'MTB29', 8, -2, ['M1', -6, -1, 8]],
                ['PC-305', 'Pedal Serra', 'SPD700', 9, -1, ['M2', -4, 2, 2]],
                ['PC-306', 'Ciclo Vale', 'MTB29', 10, 4, ['M1', 1, 7, 0]],
            ] as [$code, $customer, $product, $quantity, $due, $plan]) {
                $order = CustomerOrder::firstOrCreate(['code' => $code], [
                    'customer' => $customer,
                    'product_id' => $products[$product]->id,
                    'quantity' => $quantity,
                    'due_date' => $date($due),
                ]);

                if ($plan === null || ! $order->wasRecentlyCreated) {
                    continue;
                }

                [$resource, $start, $end, $produced] = $plan;
                $order->productionOrder()->create([
                    'production_resource_id' => $resources[$resource]->id,
                    'planned_quantity' => $quantity,
                    'produced_quantity' => $produced,
                    'planned_start' => $date($start),
                    'planned_end' => $date($end),
                    'position' => (int) ProductionOrder::max('position') + 1,
                    'version' => 1,
                ]);
            }
        });
    }
}
