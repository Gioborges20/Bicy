<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cada ordem passa a guardar os recursos de todas as etapas, que podem ser trocados na programação. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_orders', fn (Blueprint $table) => $table->json('steps')->nullable());

        foreach (DB::table('production_orders')->get() as $order) {
            $steps = DB::table('product_route_steps')->where('product_id', $order->product_id)->orderBy('sequence')->get()
                ->map(fn ($step) => [
                    'sequence' => (int) $step->sequence,
                    'resource_id' => (int) $step->production_resource_id,
                    'unit_time_min' => (float) $step->unit_time_min,
                ])->all();

            // Mantém o recurso que a ordem usava, como recurso da primeira etapa.
            $first = $steps[0] ?? ['sequence' => 1, 'unit_time_min' => 0];
            $steps[0] = [...$first, 'resource_id' => (int) $order->production_resource_id];

            DB::table('production_orders')->where('id', $order->id)->update(['steps' => json_encode($steps)]);
        }

        Schema::table('production_orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('production_resource_id'));
    }

    public function down(): void
    {
        throw new RuntimeException('Esta migration não tem rollback. Para recomeçar, use migrate:fresh (apaga os dados).');
    }
};
