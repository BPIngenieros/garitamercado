<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 160)->nullable();
            $table->string('ruc', 11)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('footer', 160)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('ticket_series', 12)->default('T001');
            $table->string('note_series', 12)->default('NV01');
            $table->boolean('confirm_mode')->default(false);
            $table->boolean('custom_enabled')->nullable();
            $table->unsignedInteger('custom_max_cents')->nullable();
        });
        DB::table('market_settings')->insert(['id' => 1]);

        Schema::table('tariffs', function (Blueprint $table) {
            $table->string('color', 7)->nullable();
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->index('opened_at');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->index(['document_type', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->dropIndex(['document_type', 'status', 'created_at']));
        Schema::table('cash_registers', fn (Blueprint $table) => $table->dropIndex(['opened_at']));
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::table('tariffs', fn (Blueprint $table) => $table->dropColumn('color'));
        Schema::dropIfExists('market_settings');
    }
};
