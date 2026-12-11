<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('opening_cents');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('open_user_id')
                ->virtualAs('case when closed_at is null then user_id else null end')->unique();
            $table->index(['user_id', 'opened_at']);
        });

        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('shortcut')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('active_shortcut')
                ->virtualAs('case when is_active then shortcut else null end')->unique();
            $table->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 24);
            $table->string('series', 12);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->unique(['document_type', 'series']);
        });
        DB::table('document_sequences')->insert(['document_type' => 'ticket', 'series' => 'T001']);

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->string('document_type', 24);
            $table->string('series', 12);
            $table->unsignedBigInteger('number');
            $table->string('concept');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedBigInteger('total_cents');
            $table->string('status', 16)->default('valid');
            $table->json('ticket_snapshot');
            $table->timestamp('created_at');
            $table->unique(['document_type', 'series', 'number']);
            $table->index(['cash_register_id', 'status', 'id']);
            $table->index('created_at');
        });

        Schema::create('ticket_reprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('requested_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_reprints');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('tariffs');
        Schema::dropIfExists('cash_registers');
    }
};
