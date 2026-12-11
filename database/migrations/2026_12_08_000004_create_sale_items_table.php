<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('line_number');
            $table->string('concept');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedBigInteger('total_cents');
            $table->unique(['sale_id', 'line_number']);
        });
    }

    public function down(): void
    {
        if (DB::table('sale_items')->exists()) {
            throw new RuntimeException('Hay cobros con varios servicios. Conserva el detalle de esos comprobantes.');
        }

        Schema::dropIfExists('sale_items');
    }
};
