<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('session_date');
            $table->unsignedSmallInteger('slot')->default(1);
            $table->timestamp('check_in_closes_at')->nullable();
            $table->timestamps();
            $table->unique(['batch_id', 'session_date', 'slot'], 'attendance_sessions_batch_slot');
        });

        Schema::create('attendance_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 24);
            $table->string('source', 24);
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->unique(['attendance_session_id', 'student_id'], 'attendance_marks_unique_student');
            $table->index('student_id');
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->uuid('issuance_key')->unique();
            $table->string('certificate_number', 60)->unique();
            $table->string('verification_code', 128)->unique();
            $table->string('status', 32)->default('issued');
            $table->json('certificate_snapshot');
            $table->string('pdf_storage_key')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('attendance_marks');
        Schema::dropIfExists('attendance_sessions');
    }
};
