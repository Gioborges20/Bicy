<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Product;
use Database\Seeders\PlanningDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 12:00:00');
        $this->seed(PlanningDemoSeeder::class);
    }

    public function test_it_creates_a_pending_request_that_enters_the_planning(): void
    {
        // Mesmo produto do PED-0005, que o estoque atende.
        $product = CustomerOrder::where('code', 'PED-0005')->firstOrFail()->product;

        $this->postJson('/api/customer-orders', [
            'customer' => '  Bike Center  ', 'product_id' => $product->id, 'quantity' => 10,
            'due_date' => '2026-12-20', 'priority' => 'alta',
        ])->assertCreated()
            ->assertJsonPath('data.code', 'PED-0010')
            ->assertJsonPath('data.customer', 'Bike Center')
            ->assertJsonPath('data.status', 'pendente')
            ->assertJsonPath('data.ordered_at', '2026-12-01')
            ->assertJsonPath('data.open', true);

        $requests = collect($this->getJson('/api/planning')->json('customer_orders'))->keyBy('code');
        $this->assertSame('Atendível', $requests['PED-0010']['availability']['status']);
        $this->assertSame(10, $requests['PED-0010']['unplanned_quantity']);
    }

    public function test_a_new_request_can_receive_a_production_order(): void
    {
        $product = CustomerOrder::where('code', 'PED-0005')->firstOrFail()->product;
        $id = $this->postJson('/api/customer-orders', [
            'customer' => 'Bike Center', 'product_id' => $product->id, 'quantity' => 10,
            'due_date' => '2026-12-20', 'priority' => 'normal',
        ])->assertCreated()->json('data.id');

        $this->postJson('/api/production-orders', [
            'customer_order_id' => $id, 'planned_quantity' => 10,
            'planned_start' => '2026-12-02', 'planned_end' => '2026-12-05',
        ])->assertCreated()->assertJsonPath('data.customer_order_code', 'PED-0010');
    }

    public function test_it_validates_new_requests(): void
    {
        $this->postJson('/api/customer-orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer', 'product_id', 'quantity', 'due_date', 'priority']);

        $product = Product::firstOrFail();
        $valid = [
            'customer' => 'Bike Center', 'product_id' => $product->id, 'quantity' => 10,
            'due_date' => '2026-12-20', 'priority' => 'normal',
        ];

        foreach ([['quantity', 0], ['quantity', 1.5], ['due_date', '2026-11-30'], ['priority', 'urgente'], ['customer', '   ']] as [$field, $value]) {
            $this->postJson('/api/customer-orders', [...$valid, $field => $value])
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }

        $product->update(['active' => false]);
        $this->postJson('/api/customer-orders', $valid)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id' => 'Este produto está fora de linha.']);

        $this->assertDatabaseCount('customer_orders', 9);
    }

    public function test_reseeding_keeps_requests_created_in_the_system(): void
    {
        $product = Product::firstOrFail();
        $this->postJson('/api/customer-orders', [
            'customer' => 'Bike Center', 'product_id' => $product->id, 'quantity' => 10,
            'due_date' => '2026-12-20', 'priority' => 'normal',
        ])->assertCreated();

        $this->seed(PlanningDemoSeeder::class);

        $this->assertDatabaseHas('customer_orders', ['code' => 'PED-0010', 'customer' => 'Bike Center']);
        $this->assertDatabaseCount('customer_orders', 10);
    }
}
