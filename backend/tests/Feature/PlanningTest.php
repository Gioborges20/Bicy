<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionLine;
use App\Models\ProductionOrder;
use Database\Seeders\PlanningDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 12:00:00');
        $this->seed(PlanningDemoSeeder::class);
    }

    public function test_demand_applies_loss_includes_stock_orders_and_counts_nothing_twice(): void
    {
        $planning = $this->getJson('/api/planning')->assertOk();
        $materials = collect($planning->json('materials'))->keyBy('code');

        // Sem reserva: OP-0007 (20 kits), OP-0008 (10 infantis, estoque), PED-0005 (10) e PED-0006 (60).
        $this->assertSame(80, $materials['M004']['required_quantity']);
        $this->assertSame(160, $materials['M006']['required_quantity']);
        // Tubo com 5% de perda: (20 × 4 + 60 × 7) × 1,05.
        $this->assertSame(525, $materials['M001']['required_quantity']);
        // Saldo livre = disponível - reservado: 80 - 30.
        $this->assertSame(50, $materials['M006']['free_quantity']);
        $this->assertSame(110, $materials['M006']['shortage']);
        $this->assertSame(['M006'], $materials->where('shortage', '>', 0)->keys()->all());
        $this->assertSame('Abaixo do mínimo', $materials['M019']['status']);
        $this->assertCount(9, $planning->json('customer_orders'));
    }

    public function test_it_tells_whether_each_open_request_can_be_met(): void
    {
        $requests = collect($this->getJson('/api/planning')->json('customer_orders'))->keyBy('code');

        $this->assertSame('Atendível', $requests['PED-0005']['availability']['status']);
        $this->assertSame(['Pneu aro 29'], $requests['PED-0006']['availability']['missing']);
        $this->assertSame('Material reservado', $requests['PED-0003']['availability']['status']);
        $this->assertNull($requests['PED-0001']['availability']);
        $this->assertSame(4, $requests->where('status', 'pendente')->count());
    }

    public function test_it_warns_about_deadlines_maintenance_and_capacity(): void
    {
        $request = CustomerOrder::where('code', 'PED-0006')->firstOrFail();
        // 60 bicicletas em um único dia: a pintura precisaria de 20 h e tem 8 h.
        $this->postJson('/api/production-orders', [
            'customer_order_id' => $request->id, ...$this->newAttributes(60), 'planned_end' => '2026-12-02',
        ])->assertCreated();

        $orders = collect($this->getJson('/api/planning')->json('production_orders'))->keyBy('code');
        $warnings = fn (string $code) => implode(' ', $orders[$code]['warnings']);

        $this->assertTrue($orders['OP-0003']['late_forecast']);
        $this->assertStringContainsString('após a entrega', $warnings('OP-0003'));
        $this->assertStringContainsString('já passou', $warnings('OP-0004'));
        $this->assertStringContainsString('Bancada de montagem de rodas está em manutenção', $warnings('OP-0007'));
        $this->assertStringContainsString('Capacidade excedida em Pintura', $warnings('OP-0009'));
        $this->assertStringContainsString('Falta de material: Pneu aro 29', $warnings('OP-0009'));
        $this->assertSame([], $orders['OP-0001']['warnings']);
    }

    public function test_releasing_producing_and_cancelling_keep_the_stock_consistent(): void
    {
        $seat = fn () => Material::where('code', 'M004')->firstOrFail();
        $url = '/api/production-orders/'.$this->notStartedOrder()->id;

        // OP-0006 já está liberada: produzir 4 consome 4 selins do estoque e da reserva.
        $this->putJson($url, [...$this->editAttributes(), 'produced_quantity' => 4])
            ->assertOk()->assertJsonPath('data.status', 'Em andamento');
        $this->assertSame([146.0, 30.0], [$seat()->stock_quantity, $seat()->reserved_quantity]);

        // Cancelar devolve a reserva das 6 restantes; o que foi consumido não volta.
        $this->putJson($url, [...$this->editAttributes(), 'produced_quantity' => 4, 'action' => 'cancel', 'notes' => 'Teste'])
            ->assertOk()->assertJsonPath('data.status', 'Cancelada')->assertJsonPath('data.notes', 'Teste');
        $this->assertSame([146.0, 24.0], [$seat()->stock_quantity, $seat()->reserved_quantity]);

        $kit = ProductionOrder::where('code', 'OP-0007')->firstOrFail();
        $this->putJson("/api/production-orders/{$kit->id}", [
            'planned_start' => $kit->planned_start, 'planned_end' => $kit->planned_end,
            'produced_quantity' => 0, 'version' => 1, 'action' => 'release',
        ])->assertOk()->assertJsonPath('data.status', 'Liberada');
        $this->assertSame(70.0, Material::where('code', 'M006')->firstOrFail()->reserved_quantity);
    }

    public function test_an_order_without_enough_material_cannot_be_released(): void
    {
        $request = CustomerOrder::where('code', 'PED-0006')->firstOrFail();
        $id = $this->postJson('/api/production-orders', ['customer_order_id' => $request->id, ...$this->newAttributes(60)])
            ->assertCreated()->json('data.id');
        $before = Material::orderBy('id')->get(['stock_quantity', 'reserved_quantity'])->toArray();

        $this->putJson("/api/production-orders/$id", [...$this->newAttributes(60), 'produced_quantity' => 0, 'version' => 1, 'action' => 'release'])
            ->assertUnprocessable()->assertJsonValidationErrors('material');

        $this->assertSame($before, Material::orderBy('id')->get(['stock_quantity', 'reserved_quantity'])->toArray());
        $this->assertDatabaseHas('production_orders', ['id' => $id, 'status' => 'planejada', 'version' => 1]);
    }

    public function test_priority_and_resources_of_each_step_can_be_changed(): void
    {
        $order = $this->notStartedOrder();
        $url = "/api/production-orders/{$order->id}";
        $ids = array_column($order->steps, 'resource_id');

        $this->putJson($url, [...$this->editAttributes(), 'step_resource_ids' => [$ids[0]]])
            ->assertUnprocessable()->assertJsonValidationErrors('step_resource_ids');

        $ids[3] = $ids[0];
        $this->putJson($url, [...$this->editAttributes(), 'priority' => 'alta', 'step_resource_ids' => $ids])
            ->assertOk()->assertJsonPath('data.priority', 'alta')
            ->assertJsonPath('data.steps.3.resource_id', $ids[0]);
        $this->assertSame($ids, array_column($order->refresh()->steps, 'resource_id'));
    }

    public function test_it_loads_every_record_and_field_from_the_json_files(): void
    {
        $this->assertDatabaseCount('customer_orders', 9);
        $this->assertDatabaseCount('production_orders', 8);
        $this->assertDatabaseCount('product_route_steps', 14);
        $this->assertDatabaseHas('production_orders', ['code' => 'OP-0008', 'customer_order_id' => null, 'status' => 'planejada']);
        $this->assertDatabaseHas('production_orders', ['code' => 'OP-0005', 'status' => 'cancelada']);
        $this->assertDatabaseHas('materials', ['code' => 'M006', 'reserved_quantity' => 30, 'minimum_stock' => 100]);

        $orders = collect($this->getJson('/api/planning')->json('production_orders'))->keyBy('code');

        // Concluída com 31 de 32: encerrada, e não atrasada.
        $this->assertSame('Concluída', $orders['OP-0002']['status']);
        $this->assertSame(96, $orders['OP-0002']['progress']);
        $this->assertSame('Cancelada', $orders['OP-0005']['status']);
        $this->assertSame('Atrasada', $orders['OP-0004']['status']);
        $this->assertNull($orders['OP-0008']['due_date']);
    }

    public function test_it_accepts_several_orders_for_a_request_and_orders_for_stock(): void
    {
        $request = CustomerOrder::where('code', 'PED-0005')->firstOrFail();
        $attributes = ['customer_order_id' => $request->id, ...$this->newAttributes(10)];

        $this->postJson('/api/production-orders', $attributes)->assertCreated()
            ->assertJsonPath('data.code', 'OP-0009')->assertJsonPath('data.status', 'Planejada');
        $this->postJson('/api/production-orders', $attributes)->assertCreated()
            ->assertJsonPath('data.code', 'OP-0010');
        $this->assertSame(2, $request->productionOrders()->count());

        $this->postJson('/api/production-orders', ['product_id' => $request->product_id, ...$this->newAttributes(10)])
            ->assertCreated()->assertJsonPath('data.customer_order_id', null);
    }

    public function test_it_validates_new_orders(): void
    {
        $this->postJson('/api/production-orders', $this->newAttributes(10))
            ->assertUnprocessable()->assertJsonValidationErrors('product_id');

        $product = CustomerOrder::where('code', 'PED-0005')->firstOrFail()->product;
        $this->postJson('/api/production-orders', ['product_id' => $product->id, ...$this->newAttributes(9)])
            ->assertUnprocessable()->assertJsonValidationErrors('planned_quantity');

        foreach (['PED-0001', 'PED-0008'] as $closed) {
            $id = CustomerOrder::where('code', $closed)->value('id');
            $this->postJson('/api/production-orders', ['customer_order_id' => $id, ...$this->newAttributes(10)])
                ->assertUnprocessable()->assertJsonValidationErrors('customer_order_id');
        }

        $this->assertDatabaseCount('production_orders', 8);
    }

    public function test_it_validates_produced_quantity_and_rejects_stale_versions(): void
    {
        $order = $this->notStartedOrder();
        $attributes = $this->editAttributes();
        $url = "/api/production-orders/{$order->id}";

        foreach ([-1, 1.5] as $invalid) {
            $this->putJson($url, [...$attributes, 'produced_quantity' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('produced_quantity');
        }

        $this->putJson($url, [...$attributes, 'action' => 'conclude'])
            ->assertUnprocessable()->assertJsonValidationErrors('produced_quantity');

        // Atingir o planejado não encerra sozinho: a conclusão é explícita.
        $this->putJson($url, [...$attributes, 'produced_quantity' => $order->planned_quantity])
            ->assertOk()->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.progress', 100)->assertJsonPath('data.status', 'Em andamento');

        $this->putJson($url, $attributes)->assertConflict();
        $this->assertSame($order->planned_quantity, $order->refresh()->produced_quantity);
    }

    public function test_concluding_with_a_different_quantity_closes_the_order_and_updates_the_request(): void
    {
        $order = ProductionOrder::where('code', 'OP-0006')->firstOrFail();
        $request = $order->customerOrder;
        $url = "/api/production-orders/{$order->id}";

        // PED-0009 pede 10: concluir com 8 deixa o pedido em produção, com saldo.
        $this->putJson($url, [...$this->editAttributes(), 'produced_quantity' => 8, 'action' => 'conclude'])
            ->assertOk()->assertJsonPath('data.status', 'Concluída')
            ->assertJsonPath('data.open', false)->assertJsonPath('data.completed_at', '2026-12-01');
        $this->assertSame('em_producao', $request->refresh()->status);
        $this->assertSame(2, $request->remainingQuantity());

        $this->putJson($url, [...$this->editAttributes(), 'version' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        // Uma segunda ordem completa o pedido, inclusive com sobra.
        $id = $this->postJson('/api/production-orders', ['customer_order_id' => $request->id, ...$this->newAttributes(5)])
            ->assertCreated()->json('data.id');
        $this->putJson("/api/production-orders/$id", [
            ...$this->newAttributes(5), 'produced_quantity' => 6, 'action' => 'conclude', 'version' => 1,
        ])->assertOk()->assertJsonPath('data.progress', 100);
        $this->assertSame('atendido', $request->refresh()->status);
    }

    public function test_it_persists_the_queue_and_rejects_a_stale_or_incomplete_sequence(): void
    {
        $current = ProductionOrder::open()->orderBy('position')->pluck('id')->all();
        $reversed = array_reverse($current);

        $this->putJson('/api/production-sequence', [
            'previous_order_ids' => $current,
            'order_ids' => array_slice($reversed, 1),
        ])->assertConflict();

        $this->putJson('/api/production-sequence', [
            'previous_order_ids' => $current,
            'order_ids' => $reversed,
        ])->assertOk()->assertJsonPath('order_ids', $reversed);

        $this->assertSame($reversed, ProductionOrder::open()->orderBy('position')->pluck('id')->all());

        $this->putJson('/api/production-sequence', [
            'previous_order_ids' => $current,
            'order_ids' => $current,
        ])->assertConflict();
    }

    public function test_reseeding_preserves_changes(): void
    {
        $order = ProductionOrder::firstOrFail();
        $order->update(['produced_quantity' => 3, 'position' => 19]);
        $this->seed(PlanningDemoSeeder::class);
        $this->assertSame(3, $order->refresh()->produced_quantity);
        $this->assertSame(19, $order->position);
        $this->assertDatabaseCount('production_orders', 8);
    }

    public function test_each_order_belongs_to_the_line_of_its_product(): void
    {
        $planning = $this->getJson('/api/planning')->assertOk();
        $lines = array_column($planning->json('production_lines'), 'id', 'code');
        $orders = collect($planning->json('production_orders'))->keyBy('code');

        $this->assertSame($lines['L01'], $orders['OP-0008']['product']['production_line_id']);
        $this->assertSame($lines['L02'], $orders['OP-0007']['product']['production_line_id']);
    }

    public function test_reordering_a_line_leaves_the_other_lines_in_place(): void
    {
        $line = ProductionLine::where('code', 'L01')->value('id');
        $queue = fn () => ProductionOrder::open()->orderBy('position')->pluck('code')->all();
        $previous = ProductionOrder::open()->whereRelation('product', 'production_line_id', $line)
            ->orderBy('position')->pluck('id')->all();
        $next = array_reverse($previous);

        $this->assertSame(['OP-0003', 'OP-0004', 'OP-0006', 'OP-0007', 'OP-0008'], $queue());

        // Sem informar a linha, a lista parcial não corresponde à fila.
        $this->putJson('/api/production-sequence', ['previous_order_ids' => $previous, 'order_ids' => $next])
            ->assertConflict();

        $this->putJson('/api/production-sequence', [
            'production_line_id' => $line, 'previous_order_ids' => $previous, 'order_ids' => $next,
        ])->assertOk();

        $this->assertSame(['OP-0008', 'OP-0006', 'OP-0004', 'OP-0007', 'OP-0003'], $queue());
    }

    public function test_reseeding_assigns_lines_to_products_loaded_before_them(): void
    {
        Product::query()->update(['production_line_id' => null]);
        $this->seed(PlanningDemoSeeder::class);

        $this->assertSame(0, Product::whereNull('production_line_id')->count());
        $this->assertDatabaseCount('production_lines', 2);
    }

    private function notStartedOrder(): ProductionOrder
    {
        return ProductionOrder::where('code', 'OP-0006')->firstOrFail();
    }

    private function newAttributes(int $quantity): array
    {
        return [
            'planned_quantity' => $quantity,
            'planned_start' => '2026-12-02',
            'planned_end' => '2026-12-08',
        ];
    }

    private function editAttributes(): array
    {
        $order = $this->notStartedOrder();

        return [
            'planned_start' => $order->planned_start,
            'planned_end' => $order->planned_end,
            'produced_quantity' => 0,
            'version' => $order->version,
        ];
    }
}
