<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->restrictOnDelete();
            $table->uuid('checkout_key')->unique();
            $table->string('provider', 24);
            $table->string('environment', 16);
            $table->string('merchant_reference', 120);
            $table->string('transaction_reference', 120)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('BDT');
            $table->string('status', 32)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'application_id'], 'payment_attempts_id_application');
            $table->unique(['provider', 'environment', 'merchant_reference'], 'payment_merchant_order');
            $table->unique(['provider', 'environment', 'transaction_reference'], 'payment_merchant_transaction');
            $table->index(['application_id', 'status']);
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_attempt_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('provider', 24);
            $table->string('environment', 16);
            $table->string('event_reference', 150);
            $table->string('processing_status', 32)->default('pending');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'environment', 'event_reference'], 'payment_events_reference');
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id')->unique();
            $table->unsignedBigInteger('payment_attempt_id')->unique();
            $table->string('receipt_number', 48)->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('BDT');
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->foreign(['payment_attempt_id', 'application_id'], 'payment_receipts_attempt_application_fk')
                ->references(['id', 'application_id'])->on('payment_attempts')->restrictOnDelete();
        });

        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_attempt_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->uuid('refund_key')->unique();
            $table->string('provider_reference', 120)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('BDT');
            $table->string('status', 32)->default('pending');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payment_receipts');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_attempts');
    }
};
