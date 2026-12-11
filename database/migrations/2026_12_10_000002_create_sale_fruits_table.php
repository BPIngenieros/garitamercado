<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_fruits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('fruit_type_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->unique(['sale_id', 'fruit_type_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('sale_fruits')->exists()) {
            throw new RuntimeException('Hay comprobantes con frutas registradas. Conserva su detalle.');
        }

        Schema::dropIfExists('sale_fruits');
    }
};
