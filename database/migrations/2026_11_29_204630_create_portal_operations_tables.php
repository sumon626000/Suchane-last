<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 48);
            $table->string('slug', 120);
            $table->string('title_bn', 200);
            $table->string('title_en', 200);
            $table->text('body_bn')->nullable();
            $table->text('body_en')->nullable();
            $table->string('destination_url', 2048)->nullable();
            $table->json('details')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['kind', 'slug']);
            $table->index(['kind', 'published_at', 'position'], 'portal_entries_publication_order');
        });

        Schema::create('portal_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_entry_id')->constrained()->restrictOnDelete();
            $table->string('storage_key')->unique();
            $table->string('caption_bn', 180)->nullable();
            $table->string('caption_en', 180)->nullable();
            $table->string('alt_bn', 180)->nullable();
            $table->string('alt_en', 180)->nullable();
            $table->string('media_type', 100);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('portal_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('portal_menu_items')->restrictOnDelete();
            $table->foreignId('portal_entry_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 80)->unique();
            $table->string('label_bn', 160);
            $table->string('label_en', 160);
            $table->string('destination', 2048)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
        });

        Schema::create('portal_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value');
            $table->timestamps();
        });

        Schema::create('support_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 48)->unique();
            $table->longText('encrypted_message');
            $table->string('status', 24)->default('open');
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event_code', 80);
            $table->string('channel', 24);
            $table->string('locale', 5);
            $table->string('subject', 220);
            $table->text('message');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['event_code', 'channel', 'locale'], 'notification_templates_event_locale');
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('delivery_key', 120)->unique();
            $table->string('event_code', 80);
            $table->string('channel', 24);
            $table->string('locale', 5);
            $table->longText('encrypted_destination')->nullable();
            $table->string('status', 24)->default('queued');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('failure_code', 80)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('request_reference', 80)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('created_at');
            $table->index(['subject_type', 'subject_id', 'created_at'], 'audit_events_subject_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('support_requests');
        Schema::dropIfExists('portal_settings');
        Schema::dropIfExists('portal_menu_items');
        Schema::dropIfExists('portal_assets');
        Schema::dropIfExists('portal_entries');
    }
};
