<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->unsignedBigInteger('application_id')->nullable()->change();
            $table->foreignId('holder_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('certificates')->whereNull('application_id')->exists()) {
            throw new RuntimeException('This rollback would remove the ability to represent manually issued certificates.');
        }

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('holder_id');
            $table->dropConstrainedForeignId('course_id');
            $table->unsignedBigInteger('application_id')->nullable(false)->change();
        });
    }
};
