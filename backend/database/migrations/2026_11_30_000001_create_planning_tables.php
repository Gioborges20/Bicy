<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'materials', 'production_resources'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                if ($name === 'materials') {
                    $table->unsignedInteger('stock_quantity');
                }
                $table->timestamps();
            });
        }

        Schema::create('material_product', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained();
            $table->foreignId('material_id')->constrained();
            $table->unsignedInteger('quantity_per_unit');
            $table->primary(['product_id', 'material_id']);
        });

        Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('customer');
            $table->foreignId('product_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->date('due_date')->index();
            $table->timestamps();
        });

        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_order_id')->unique()->constrained();
            $table->foreignId('production_resource_id')->constrained();
            $table->unsignedInteger('planned_quantity');
            $table->unsignedInteger('produced_quantity')->default(0);
            $table->date('planned_start');
            $table->date('planned_end');
            $table->unsignedBigInteger('position')->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('production_sequence', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedBigInteger('revision')->default(0);
        });

        DB::table('production_sequence')->insert(['id' => 1]);
    }

    public function down(): void
    {
        foreach (['production_sequence', 'production_orders', 'customer_orders', 'material_product', 'production_resources', 'materials', 'products'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
