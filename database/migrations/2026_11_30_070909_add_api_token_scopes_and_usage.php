<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_api_tokens', function (Blueprint $table): void {
            $table->string('label', 80)->nullable();
            $table->json('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->index(['user_id', 'revoked_at', 'expires_at'], 'account_active_tokens');
        });
    }

    public function down(): void
    {
        Schema::table('account_api_tokens', function (Blueprint $table): void {
            $table->dropIndex('account_active_tokens');
            $table->dropColumn(['label', 'abilities', 'last_used_at', 'revoked_at']);
        });
    }
};
