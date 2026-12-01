<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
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

    public function test_it_aggregates_shared_demand_and_subtracts_produced_units(): void
    {
        $planning = $this->getJson('/api/planning')->assertOk();
        $materials = collect($planning->json('materials'))->keyBy('code');

        // Selim: saldos dos pedidos PED-0003 (15), 0004 (9), 0005 (10), 0006 (60) e 0009 (10).
        $this->assertSame(104, $materials['M004']['required_quantity']);
        $this->assertSame(0, $materials['M004']['shortage']);
        // Pneu aro 29: mountain bikes (15 + 60) e kits de roda (20), 2 por unidade.
        $this->assertSame(190, $materials['M006']['required_quantity']);
        $this->assertSame(110, $materials['M006']['shortage']);
        $this->assertSame(['M006'], $materials->where('shortage', '>', 0)->keys()->all());
        $this->assertCount(6, $planning->json('customer_orders'));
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

        $this->putJson($url, [...$attributes, 'conclude' => true])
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
        $this->putJson($url, [...$this->editAttributes(), 'produced_quantity' => 8, 'conclude' => true])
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
            ...$this->newAttributes(5), 'produced_quantity' => 6, 'conclude' => true, 'version' => 1,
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

    private function notStartedOrder(): ProductionOrder
    {
        return ProductionOrder::where('code', 'OP-0006')->firstOrFail();
    }

    private function newAttributes(int $quantity): array
    {
        return [
            'planned_quantity' => $quantity,
            'production_resource_id' => $this->notStartedOrder()->production_resource_id,
            'planned_start' => '2026-12-02',
            'planned_end' => '2026-12-08',
        ];
    }

    private function editAttributes(): array
    {
        $order = $this->notStartedOrder();

        return [
            'production_resource_id' => $order->production_resource_id,
            'planned_start' => $order->planned_start,
            'planned_end' => $order->planned_end,
            'produced_quantity' => 0,
            'version' => $order->version,
        ];
    }
}
