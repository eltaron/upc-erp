<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 15 — e-invoicing documents (ZATCA UBL XML / ETA JSON). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('e_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('authority', 10); // zatca|eta
            $table->string('document_type', 30)->default('simplified'); // simplified|standard (ZATCA), invoice (ETA)
            $table->string('uuid', 64)->index();
            $table->string('status', 20)->default('generated'); // generated|submitted|cleared|reported|rejected|failed
            $table->longText('payload')->nullable(); // XML (ZATCA) or JSON (ETA)
            $table->text('qr_payload')->nullable(); // ZATCA TLV base64
            $table->string('document_hash', 64)->nullable();
            $table->json('response')->nullable(); // authority/gateway response
            $table->timestamp('submitted_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['invoice_id', 'authority']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('e_invoices');
    }
};
