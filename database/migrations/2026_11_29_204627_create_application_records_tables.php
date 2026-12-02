<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('admission_session_id');
            $table->unsignedBigInteger('admission_offering_id');
            $table->unsignedBigInteger('admission_form_version_id');
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->uuid('submission_key');
            $table->string('tracking_number', 48)->nullable()->unique();
            $table->string('status', 32)->default('draft');
            $table->longText('encrypted_form_data')->nullable();
            $table->json('admission_snapshot')->nullable();
            $table->unsignedBigInteger('fee_minor')->nullable();
            $table->char('currency', 3)->default('BDT');
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->foreign(['admission_offering_id', 'admission_session_id'], 'applications_offering_session_fk')
                ->references(['id', 'admission_session_id'])->on('admission_offerings')->restrictOnDelete();
            $table->foreign(['admission_form_version_id', 'admission_session_id'], 'applications_form_session_fk')
                ->references(['id', 'admission_session_id'])->on('admission_form_versions')->restrictOnDelete();
            $table->foreign(['batch_id', 'admission_offering_id'], 'applications_batch_offering_fk')
                ->references(['id', 'admission_offering_id'])->on('batches')->restrictOnDelete();

            $table->unique(['applicant_id', 'submission_key']);
            $table->index(['admission_offering_id', 'status', 'submitted_at'], 'applications_offering_status');
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->restrictOnDelete();
            $table->string('kind', 40);
            $table->unsignedInteger('version');
            $table->string('storage_key')->unique();
            $table->string('media_type', 100);
            $table->unsignedBigInteger('byte_count');
            $table->unsignedInteger('width_px')->nullable();
            $table->unsignedInteger('height_px')->nullable();
            $table->char('sha256', 64);
            $table->timestamp('superseded_at')->nullable();
            $table->timestamps();
            $table->unique(['application_id', 'kind', 'version'], 'application_documents_version');
        });

        Schema::create('application_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('prior_status', 32);
            $table->string('resulting_status', 32);
            $table->longText('encrypted_note')->nullable();
            $table->timestamps();
            $table->index(['application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_reviews');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('applications');
    }
};
