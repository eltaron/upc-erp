<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 14 — OCR document intake + contract e-signature.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocr_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('path'); // private disk
            $table->string('mime', 80)->nullable();
            $table->string('driver', 30)->default('stub'); // tesseract|stub
            $table->string('status', 20)->default('processed'); // processed|failed|reviewed
            $table->longText('raw_text')->nullable();
            $table->json('extracted')->nullable(); // supplier, invoice_no, date, subtotal, vat, total, currency
            $table->foreignId('expense_id')->nullable()->constrained()->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('signature_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject_type', 40)->nullable(); // contract|sale_contract|quotation|custom
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('title');
            $table->longText('body')->nullable(); // document text/HTML shown to signer
            $table->string('signer_name');
            $table->string('signer_email')->nullable();
            $table->string('signer_phone', 40)->nullable();
            $table->string('token_hash', 64)->index(); // sha256 of the sign-link token
            $table->string('status', 20)->default('sent'); // sent|viewed|signed|declined|expired
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signature_type', 10)->nullable(); // typed|drawn
            $table->longText('signature_data')->nullable(); // typed name or PNG data URI
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_user_agent')->nullable();
            $table->string('document_hash', 64)->nullable(); // sha256(body+signer+signed_at)
            $table->json('audit')->nullable(); // [{event, at, ip}]
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signature_requests');
        Schema::dropIfExists('ocr_documents');
    }
};
