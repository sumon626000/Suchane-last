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
        foreach (['districts', 'upazilas'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedInteger('position')->default(0);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['districts', 'upazilas'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('position');
            });
        }
    }
};
