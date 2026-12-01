<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Completa o banco com os campos e regras do documento "Layout dos Arquivos JSON". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('unit')->default('UN');
            $table->unsignedInteger('min_lot')->default(1);
            $table->boolean('active')->default(true);
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->string('type')->default('componente');
            $table->string('unit')->default('UN');
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->decimal('reserved_quantity', 12, 3)->default(0);
            $table->decimal('minimum_stock', 12, 3)->default(0);
            $table->date('stock_updated_at')->nullable();
        });
        Schema::table('materials', fn (Blueprint $table) => $table->decimal('stock_quantity', 12, 3)->change());

        Schema::table('material_product', fn (Blueprint $table) => $table->decimal('loss_percent', 5, 2)->nullable());
        Schema::table('material_product', fn (Blueprint $table) => $table->decimal('quantity_per_unit', 12, 3)->change());

        Schema::table('production_resources', function (Blueprint $table) {
            $table->string('type')->default('maquina');
            $table->decimal('hours_per_day', 4, 2)->default(8);
            $table->string('status')->default('disponivel');
        });

        Schema::create('product_route_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->foreignId('production_resource_id')->constrained();
            $table->decimal('unit_time_min', 8, 2);
            $table->unique(['product_id', 'sequence']);
        });

        Schema::table('customer_orders', function (Blueprint $table) {
            $table->date('ordered_at')->nullable();
            $table->string('priority')->default('normal');
            $table->string('status')->default('pendente');
        });

        Schema::table('production_orders', function (Blueprint $table) {
            $table->string('code')->nullable()->unique();
            $table->foreignId('product_id')->nullable()->constrained();
            $table->string('priority')->default('normal');
            $table->date('issued_at')->nullable();
            $table->date('completed_at')->nullable();
            $table->string('status')->default('planejada');
            $table->text('notes')->nullable();
        });

        // Um pedido passa a aceitar várias ordens. O índice comum vem antes porque o MySQL
        // não remove o único índice usado pela chave estrangeira.
        Schema::table('production_orders', fn (Blueprint $table) => $table->index('customer_order_id'));
        Schema::table('production_orders', fn (Blueprint $table) => $table->dropUnique(['customer_order_id']));
        Schema::table('production_orders', fn (Blueprint $table) => $table->unsignedBigInteger('customer_order_id')->nullable()->change());

        // Ordens que já existiam: mantém o número que a tela mostrava e deduz o produto e a situação.
        foreach (DB::table('production_orders')->get() as $order) {
            $done = $order->produced_quantity >= $order->planned_quantity;

            DB::table('production_orders')->where('id', $order->id)->update([
                'code' => sprintf('OP-%04d', $order->id + 202),
                'product_id' => DB::table('customer_orders')->where('id', $order->customer_order_id)->value('product_id'),
                'status' => $done ? 'concluida' : ($order->produced_quantity > 0 ? 'em_producao' : 'planejada'),
                'completed_at' => $done ? $order->planned_end : null,
                'issued_at' => substr((string) $order->created_at, 0, 10) ?: $order->planned_start,
            ]);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Esta migration não tem rollback. Para recomeçar, use migrate:fresh (apaga os dados).');
    }
};
