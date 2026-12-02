<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('auth_version')->default(1);
            $table->text('office_mfa_secret')->nullable();
            $table->unsignedBigInteger('office_mfa_last_step')->nullable();
        });

        Schema::create('office_recovery_codes', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('code_digest', 64);
            $table->primary(['user_id', 'code_digest']);
        });

        Schema::create('account_api_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_digest', 64)->unique();
            $table->string('scope', 12);
            $table->unsignedBigInteger('auth_version');
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_api_tokens');
        Schema::dropIfExists('office_recovery_codes');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['auth_version', 'office_mfa_secret', 'office_mfa_last_step']);
        });
    }
};
