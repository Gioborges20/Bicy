<?php

namespace Database\Seeders;

use App\Models\CustomerOrder;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionLine;
use App\Models\ProductionOrder;
use App\Models\ProductionResource;
use App\Services\ProductionPlanning;
use Illuminate\Database\Seeder;

/**
 * Carga inicial a partir de database/data/*.json.
 * Registros já existentes (pelo código) não são alterados, para preservar a programação feita no sistema.
 */
class PlanningDemoSeeder extends Seeder
{
    public function run(ProductionPlanning $planning): void
    {
        $planning->change(function () {
            $stock = array_column($this->read('estoque'), null, 'material');
            $materials = [];
            foreach ($this->read('materiais') as $row) {
                $position = $stock[$row['codigo']];
                $materials[$row['codigo']] = Material::firstOrCreate(['code' => $row['codigo']], [
                    'name' => $row['descricao'],
                    'type' => $row['tipo'],
                    'unit' => $row['unidade_medida'],
                    'lead_time_days' => $row['prazo_reposicao_dias'],
                    'stock_quantity' => $position['quantidade_disponivel'],
                    'reserved_quantity' => $position['quantidade_reservada'],
                    'minimum_stock' => $position['estoque_minimo'],
                    'stock_updated_at' => $position['data_atualizacao'],
                ]);
            }

            $resources = [];
            foreach ($this->read('recursos') as $row) {
                $resources[$row['codigo']] = ProductionResource::firstOrCreate(['code' => $row['codigo']], [
                    'name' => $row['descricao'],
                    'type' => $row['tipo'],
                    'hours_per_day' => $row['capacidade_horas_dia'],
                    'status' => $row['status'],
                ]);
            }

            $structures = array_column($this->read('estrutura_produtos'), 'componentes', 'produto');
            $products = [];
            foreach ($this->read('produtos') as $row) {
                $code = $row['codigo'];
                $products[$code] = Product::firstOrCreate(['code' => $code], [
                    'name' => $row['descricao'],
                    'unit' => $row['unidade_medida'],
                    'min_lot' => $row['lote_minimo'],
                    'active' => $row['ativo'],
                ]);

                if (! $products[$code]->wasRecentlyCreated) {
                    continue;
                }

                foreach ($structures[$code] as $component) {
                    $products[$code]->materials()->attach($materials[$component['material']]->id, [
                        'quantity_per_unit' => $component['quantidade'],
                        'loss_percent' => $component['perda_percentual'] ?? null,
                    ]);
                }

                foreach ($row['roteiro'] as $step) {
                    $products[$code]->routeSteps()->create([
                        'sequence' => $step['sequencia'],
                        'production_resource_id' => $resources[$step['recurso']]->id,
                        'unit_time_min' => $step['tempo_unitario_min'],
                    ]);
                }
            }

            foreach ($this->read('linhas_producao') as $row) {
                $line = ProductionLine::firstOrCreate(['code' => $row['codigo']], ['name' => $row['descricao']]);

                // Só preenche quem está sem linha, inclusive produtos carregados antes das linhas existirem.
                Product::whereIn('code', $row['produtos'])->whereNull('production_line_id')
                    ->update(['production_line_id' => $line->id]);
            }

            $requests = [];
            foreach ($this->read('pedidos') as $row) {
                $requests[$row['numero']] = CustomerOrder::firstOrCreate(['code' => $row['numero']], [
                    'customer' => $row['cliente'],
                    'product_id' => $products[$row['produto']]->id,
                    'quantity' => $row['quantidade'],
                    'ordered_at' => $row['data_pedido'],
                    'due_date' => $row['data_entrega'],
                    'priority' => $row['prioridade'],
                    'status' => $row['status'],
                ]);
            }

            foreach ($this->read('ordens_producao') as $row) {
                ProductionOrder::firstOrCreate(['code' => $row['numero']], [
                    'product_id' => $products[$row['produto']]->id,
                    'customer_order_id' => $row['pedido'] === null ? null : $requests[$row['pedido']]->id,
                    // O layout não define recursos na ordem; ela começa com os do roteiro do produto.
                    'steps' => ProductionOrder::stepsFromRoute($products[$row['produto']]),
                    'priority' => $row['prioridade'],
                    'planned_quantity' => $row['quantidade_planejada'],
                    'produced_quantity' => $row['quantidade_produzida'],
                    'issued_at' => $row['data_emissao'],
                    'planned_start' => $row['data_inicio_prevista'],
                    'planned_end' => $row['data_fim_prevista'],
                    'completed_at' => $row['data_conclusao'],
                    'status' => $row['status'],
                    'notes' => $row['observacao'],
                    'position' => $row['sequencia_programacao'],
                    'version' => 1,
                ]);
            }
        });
    }

    private function read(string $name): array
    {
        return json_decode(file_get_contents(database_path("data/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
