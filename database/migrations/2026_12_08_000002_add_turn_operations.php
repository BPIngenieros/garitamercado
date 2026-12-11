<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fruit_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_quick')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('document', 20)->unique();
            $table->timestamps();
        });
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->unsignedBigInteger('movement_version')->default(0);
            $table->unsignedBigInteger('expected_cents')->nullable();
            $table->unsignedBigInteger('counted_cents')->nullable();
            $table->bigInteger('difference_cents')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('closing_note', 240)->nullable();
            $table->json('closing_snapshot')->nullable();
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fruit_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('fruit_name', 80)->nullable();
            $table->string('plate', 16)->nullable();
            $table->string('notes', 240)->nullable();
            $table->char('intent_hash', 64)->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 240)->nullable();
        });
        DB::table('document_sequences')->insert(['document_type' => 'nota_venta', 'series' => 'NV01']);
    }

    public function down(): void
    {
        DB::table('document_sequences')->where('document_type', 'nota_venta')->delete();
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('fruit_type_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['fruit_name', 'plate', 'notes', 'intent_hash', 'voided_at', 'void_reason']);
        });
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn(['movement_version', 'expected_cents', 'counted_cents', 'difference_cents', 'closing_note', 'closing_snapshot']);
        });
        Schema::dropIfExists('customers');
        Schema::dropIfExists('fruit_types');
    }
};
