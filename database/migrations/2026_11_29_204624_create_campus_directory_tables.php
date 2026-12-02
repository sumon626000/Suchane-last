<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name_bn', 120);
            $table->string('name_en', 120);
            $table->timestamps();
        });

        Schema::create('upazilas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->string('code', 24);
            $table->string('name_bn', 120);
            $table->string('name_en', 120);
            $table->timestamps();
            $table->unique(['district_id', 'code']);
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('upazila_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name_bn', 160);
            $table->string('name_en', 160);
            $table->text('address_bn')->nullable();
            $table->text('address_en')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('map_url', 2048)->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
        Schema::dropIfExists('upazilas');
        Schema::dropIfExists('districts');
    }
};
