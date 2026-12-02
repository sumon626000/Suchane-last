<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operation_backups', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('schedule_date')->nullable()->unique();
            $table->string('status', 16)->index();
            $table->string('driver', 16)->nullable();
            $table->unsignedBigInteger('byte_count')->nullable();
            $table->unsignedInteger('file_count')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->string('failure_code', 40)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
        Schema::create('operation_events', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40);
            $table->ulid('reference');
            $table->string('route_name', 100)->nullable();
            $table->timestamp('created_at');
            $table->index(['category', 'created_at']);
        });
        Schema::create('operation_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40)->unique();
            $table->unsignedInteger('occurrences');
            $table->unsignedInteger('generation')->default(1);
            $table->timestamp('started_at');
            $table->timestamp('checked_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
        });

        DB::table('permissions')->insertOrIgnore([
            'code' => 'operations.manage', 'label_bn' => 'ব্যাকআপ ও সিস্টেম তদারকি', 'label_en' => 'Manage backups and operations',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $admin = DB::table('roles')->where('code', 'admin')->value('id');
        if ($admin) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => $admin, 'permission_id' => DB::table('permissions')->where('code', 'operations.manage')->value('id'),
            ]);
        }
    }

    public function down(): void
    {
        $permission = DB::table('permissions')->where('code', 'operations.manage');
        DB::table('permission_role')->whereIn('permission_id', (clone $permission)->select('id'))->delete();
        $permission->delete();
        Schema::dropIfExists('operation_incidents');
        Schema::dropIfExists('operation_events');
        Schema::dropIfExists('operation_backups');
    }
};
