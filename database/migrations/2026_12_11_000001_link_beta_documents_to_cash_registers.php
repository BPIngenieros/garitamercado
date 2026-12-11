<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('electronic_documents', function (Blueprint $table) {
            $table->foreignId('test_cash_register_id')->nullable()->index()->constrained('cash_registers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('electronic_documents')->whereNotNull('test_cash_register_id')->exists()) {
            throw new RuntimeException('Conserva los vínculos de las pruebas SUNAT con sus cajas.');
        }

        Schema::table('electronic_documents', function (Blueprint $table) {
            $table->dropIndex(['test_cash_register_id']);
            $table->dropConstrainedForeignId('test_cash_register_id');
        });
    }
};
