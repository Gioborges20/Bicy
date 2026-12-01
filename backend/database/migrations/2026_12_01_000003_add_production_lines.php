<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Controle por linha de produção: cada produto pertence a uma linha, e a ordem segue a linha do produto. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_lines', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('products', fn (Blueprint $table) => $table->foreignId('production_line_id')->nullable()->constrained());
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropConstrainedForeignId('production_line_id'));
        Schema::dropIfExists('production_lines');
    }
};
