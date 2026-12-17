<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 18 — WhatsApp + Telegram messaging: contacts/opt-in + delivery log. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('owner_type', 20)->nullable(); // client|employee|user|lead
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->string('name')->nullable();
            $table->string('channel', 20); // whatsapp|telegram
            $table->string('address'); // phone (E.164-ish) or telegram chat id
            $table->boolean('opted_in')->default(true);
            $table->timestamp('opted_in_at')->nullable();
            $table->timestamp('opted_out_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'channel', 'address']);
        });

        Schema::create('message_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('contact_id')->nullable()->constrained('message_contacts')->nullOnDelete();
            $table->string('channel', 20);
            $table->string('recipient');
            $table->string('template', 60)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('queued'); // queued|sent|delivered|read|failed|skipped_opt_out|stub
            $table->string('provider_ref')->nullable();
            $table->text('error')->nullable();
            $table->string('related_type', 40)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_deliveries');
        Schema::dropIfExists('message_contacts');
    }
};
