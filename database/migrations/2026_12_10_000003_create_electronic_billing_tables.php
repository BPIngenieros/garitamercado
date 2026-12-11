<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('electronic_billing_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('invoice_series', 4)->default('F001');
            $table->string('receipt_series', 4)->default('B001');
            $table->unsignedInteger('invoice_start')->default(1);
            $table->unsignedInteger('receipt_start')->default(1);
            $table->string('ruc', 11)->nullable();
            $table->string('legal_name', 160)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('ubigeo', 6)->nullable();
            $table->string('establishment', 4)->default('0000');
            $table->string('tax', 2)->nullable();
            $table->text('sol_user')->nullable();
            $table->text('sol_password')->nullable();
            $table->text('signing_pem')->nullable();
            $table->timestamp('certificate_expires_at')->nullable();
        });
        DB::table('electronic_billing_settings')->insert(['id' => 1]);

        Schema::create('electronic_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->boolean('test');
            $table->string('ruc', 11);
            $table->string('type', 2);
            $table->string('series', 4);
            $table->unsignedInteger('number');
            $table->date('issue_date');
            $table->unsignedInteger('summary_number')->nullable();
            $table->string('customer_number', 11)->nullable();
            $table->string('customer_name', 160);
            $table->unsignedBigInteger('total_cents');
            $table->string('status', 20);
            $table->string('sunat_ticket', 80)->nullable();
            $table->text('sunat_message')->nullable();
            $table->mediumText('xml');
            $table->mediumText('summary_xml')->nullable();
            $table->mediumText('cdr')->nullable();
            $table->timestamps();
            $table->unique(['test', 'ruc', 'series', 'number']);
            $table->unique(['test', 'ruc', 'issue_date', 'summary_number'], 'electronic_summary_number_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('electronic_documents')->exists() || DB::table('electronic_billing_settings')->whereNotNull('signing_pem')->exists()) {
            throw new RuntimeException('Conserva los comprobantes y la configuración tributaria antes de retirar estas tablas.');
        }

        Schema::dropIfExists('electronic_documents');
        Schema::dropIfExists('electronic_billing_settings');
    }
};
