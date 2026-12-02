<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_payment_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 24);
            $table->string('environment', 16);
            $table->boolean('enabled')->default(false);
            $table->longText('encrypted_credentials');
            $table->timestamps();
            $table->index(['provider', 'enabled']);
        });

        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->foreignId('merchant_payment_profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('gateway_reference', 120)->nullable();
            $table->text('checkout_url')->nullable();
            $table->timestamp('execute_started_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->unique(['provider', 'environment', 'gateway_reference'], 'payment_gateway_reference');
            $table->index(['status', 'checked_at'], 'payment_reconciliation');
        });

        Schema::table('admission_offerings', function (Blueprint $table) {
            $table->string('payment_timing', 24)->default('after_submission');
            $table->text('payment_instructions_bn')->nullable();
            $table->text('payment_instructions_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('admission_offerings', function (Blueprint $table) {
            $table->dropColumn(['payment_timing', 'payment_instructions_bn', 'payment_instructions_en']);
        });
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropIndex('payment_reconciliation');
            $table->dropUnique('payment_gateway_reference');
            $table->dropConstrainedForeignId('merchant_payment_profile_id');
            $table->dropColumn(['gateway_reference', 'checkout_url', 'execute_started_at', 'checked_at']);
        });
        Schema::dropIfExists('merchant_payment_profiles');
    }
};
