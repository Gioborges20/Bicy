<?php

namespace Tests\Feature;

use App\Models\ProductionOrder;
use Database\Seeders\PlanningDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_month_includes_open_orders_overlapping_either_boundary(): void
    {
        $this->seed(PlanningDemoSeeder::class);
        // Tira todas do mês; só as cinco abaixo recebem datas do cenário.
        ProductionOrder::query()->update(['planned_start' => '2026-11-01', 'planned_end' => '2026-11-02']);
        $completed = ProductionOrder::whereColumn('produced_quantity', '>=', 'planned_quantity')->firstOrFail();
        [$first, $last, $outside, $after] = ProductionOrder::open()->orderBy('position')->get()->all();
        $first->update(['planned_start' => '2026-11-28', 'planned_end' => '2026-12-01']);
        $last->update(['planned_start' => '2026-12-31', 'planned_end' => '2027-01-02']);
        $completed->update(['planned_start' => '2026-12-01', 'planned_end' => '2026-12-01']);
        $outside->update(['planned_start' => '2026-11-29', 'planned_end' => '2026-11-30']);
        $after->update(['planned_start' => '2027-01-01', 'planned_end' => '2027-01-02']);

        $this->getJson('/api/production-schedule?month=2026-12')
            ->assertOk()
            ->assertJsonPath('month', '2026-12')
            ->assertJsonPath('production_orders.0.id', $first->id)
            ->assertJsonPath('production_orders.1.id', $last->id)
            ->assertJsonCount(2, 'production_orders');

        $this->getJson('/api/production-schedule?month=2026-13')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('month');
    }

    public function test_reordering_a_day_preserves_positions_of_orders_outside_it(): void
    {
        $this->seed(PlanningDemoSeeder::class);
        [$first, $outside, $last, $other] = ProductionOrder::open()->orderBy('position')->get()->all();
        $first->update(['planned_start' => '2026-12-01', 'planned_end' => '2026-12-05']);
        $last->update(['planned_start' => '2026-12-05', 'planned_end' => '2026-12-05']);
        foreach ([$outside, $other] as $order) {
            $order->update(['planned_start' => '2026-12-06', 'planned_end' => '2026-12-07']);
        }
        $date = '2026-12-05';
        $previous = [$first->id, $last->id];
        $next = array_reverse($previous);

        $this->putJson('/api/production-sequence', [
            'date' => $date, 'previous_order_ids' => $previous, 'order_ids' => $next,
        ])->assertOk()->assertJsonPath('order_ids', $next);

        $this->assertSame($outside->position, $outside->fresh()->position);
        $this->getJson('/api/production-schedule?month=2026-12')
            ->assertOk()->assertJsonPath('production_orders.0.id', $last->id);

        $this->putJson('/api/production-sequence', [
            'date' => $date, 'previous_order_ids' => $previous, 'order_ids' => $next,
        ])->assertConflict();
    }
}
