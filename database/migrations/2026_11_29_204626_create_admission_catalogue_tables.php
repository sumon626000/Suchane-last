<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('title_bn', 200);
            $table->string('title_en', 200);
            $table->string('duration_bn', 100)->nullable();
            $table->string('duration_en', 100)->nullable();
            $table->string('level', 80)->nullable();
            $table->text('summary_bn')->nullable();
            $table->text('summary_en')->nullable();
            $table->text('eligibility_bn')->nullable();
            $table->text('eligibility_en')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['is_active', 'position']);
        });

        Schema::create('admission_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title_bn', 160);
            $table->string('title_en', 160);
            $table->timestamp('opens_at');
            $table->timestamp('closes_at');
            $table->date('age_reference_date')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admission_form_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_session_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->text('declaration_bn');
            $table->text('declaration_en');
            $table->json('document_rules');
            $table->json('field_rules')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['admission_session_id', 'version'], 'admission_forms_session_version');
            $table->unique(['id', 'admission_session_id'], 'admission_forms_id_session');
        });

        Schema::create('admission_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('capacity');
            $table->unsignedInteger('reserved_seats')->default(0);
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->char('currency', 3)->default('BDT');
            $table->json('stipend_rules')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['admission_session_id', 'branch_id', 'course_id'], 'admission_offerings_scope');
            $table->unique(['id', 'admission_session_id'], 'admission_offerings_id_session');
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('code', 32);
            $table->string('title_bn', 160);
            $table->string('title_en', 160);
            $table->text('schedule_bn')->nullable();
            $table->text('schedule_en')->nullable();
            $table->unsignedInteger('capacity');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['admission_offering_id', 'code']);
            $table->unique(['id', 'admission_offering_id'], 'batches_id_offering');
            $table->index(['trainer_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
        Schema::dropIfExists('admission_offerings');
        Schema::dropIfExists('admission_form_versions');
        Schema::dropIfExists('admission_sessions');
        Schema::dropIfExists('courses');
    }
};
