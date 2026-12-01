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
        $this->seed(PlanningDemoSeeder::class);
    }

    public function test_it_aggregates_shared_demand_and_subtracts_produced_units(): void
    {
        $planning = $this->getJson('/api/planning')->assertOk();
        $materials = collect($planning->json('materials'))->keyBy('code');

        // Outstanding quantities: 14 + 12 + (15 - 6) + (9 - 2) + 10.
        $this->assertSame(52, $materials['SEL']['required_quantity']);
        $this->assertSame(34, $materials['SEL']['shortage']);
        $this->assertSame(48, $materials['P29']['required_quantity']);
        $this->assertSame(0, $materials['COR']['shortage']);
        $this->assertCount(5, $planning->json('customer_orders'));
    }

    public function test_it_rejects_a_second_order_for_the_same_request(): void
    {
        $customerOrder = CustomerOrder::where('code', 'PC-301')->firstOrFail();
        $attributes = ['customer_order_id' => $customerOrder->id, ...$this->editAttributes()];

        $this->postJson('/api/production-orders', $attributes)->assertCreated()
            ->assertJsonPath('data.planned_quantity', $customerOrder->quantity)
            ->assertJsonPath('data.produced_quantity', 0);

        $this->postJson('/api/production-orders', $attributes)->assertUnprocessable()
            ->assertJsonValidationErrors('customer_order_id');

        $this->assertSame(1, $customerOrder->productionOrder()->count());
    }

    public function test_it_validates_produced_quantity_and_rejects_stale_versions(): void
    {
        $order = ProductionOrder::firstOrFail();
        $attributes = $this->editAttributes();

        foreach ([-1, 1.5, $order->planned_quantity + 1] as $invalid) {
            $this->putJson("/api/production-orders/{$order->id}", [
                ...$attributes, 'produced_quantity' => $invalid,
            ])->assertUnprocessable()->assertJsonValidationErrors('produced_quantity');
        }

        $this->putJson("/api/production-orders/{$order->id}", [
            ...$attributes, 'produced_quantity' => $order->planned_quantity,
        ])->assertOk()->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.progress', 100)->assertJsonPath('data.status', 'Concluída');

        $this->putJson("/api/production-orders/{$order->id}", $attributes)->assertConflict();
        $this->assertSame($order->planned_quantity, $order->refresh()->produced_quantity);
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
        $this->assertDatabaseCount('production_orders', 5);
    }

    private function editAttributes(): array
    {
        $order = ProductionOrder::firstOrFail();

        return [
            'production_resource_id' => $order->production_resource_id,
            'planned_start' => $order->planned_start,
            'planned_end' => $order->planned_end,
            'produced_quantity' => 0,
            'version' => $order->version,
        ];
    }
}
