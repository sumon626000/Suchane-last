<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->string('check_in_digest', 64)->nullable()->unique();
            $table->text('encrypted_code')->nullable();
            $table->foreignId('check_in_opened_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('late_after')->nullable();
            $table->index('session_date');
        });

        Schema::create('attendance_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_mark_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('previous_status', 24)->nullable();
            $table->string('resulting_status', 24);
            $table->string('source', 24);
            $table->timestamp('created_at');
            $table->index(['attendance_mark_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_changes');
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dropUnique(['check_in_digest']);
            $table->dropIndex(['session_date']);
            $table->dropConstrainedForeignId('check_in_opened_by');
            $table->dropColumn(['check_in_digest', 'encrypted_code', 'late_after']);
        });
    }
};
