<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('second_fruit_type_id')->nullable()->constrained('fruit_types')->restrictOnDelete();
            $table->string('second_fruit_name', 80)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('sales')->whereNotNull('second_fruit_type_id')->exists()) {
            throw new RuntimeException('Hay comprobantes con dos frutas. Conserva el detalle de esos comprobantes.');
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('second_fruit_type_id');
            $table->dropColumn('second_fruit_name');
        });
    }
};
