<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->boolean('showcased')->default(false);
            $table->index(['holder_id', 'course_id']);
        });

        Schema::table('notification_deliveries', function (Blueprint $table) {
            $table->longText('encrypted_payload')->nullable();
            $table->timestamp('processing_started_at')->nullable();
        });

        Schema::create('notice_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('last_user_id')->default(0);
            $table->unsignedBigInteger('maximum_user_id');
            $table->string('status', 24)->default('queued');
            $table->timestamps();
        });

        foreach (['certificates.manage' => ['সার্টিফিকেট পরিচালনা', 'Manage certificates'],
            'communications.manage' => ['যোগাযোগ পরিচালনা', 'Manage communications']] as $code => [$bn, $en]) {
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'label_bn' => $bn, 'label_en' => $en, 'created_at' => now(), 'updated_at' => now()]);
            $admin = DB::table('roles')->where('code', 'admin')->value('id');
            if ($admin) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $admin, 'permission_id' => DB::table('permissions')->where('code', $code)->value('id')]);
            }
        }
    }

    public function down(): void
    {
        $permissions = DB::table('permissions')->whereIn('code', ['certificates.manage', 'communications.manage']);
        DB::table('permission_role')->whereIn('permission_id', (clone $permissions)->pluck('id'))->delete();
        $permissions->delete();
        Schema::dropIfExists('notice_broadcasts');
        Schema::table('notification_deliveries', function (Blueprint $table) {
            $table->dropColumn(['encrypted_payload', 'processing_started_at']);
        });
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropIndex(['holder_id', 'course_id']);
            $table->dropColumn('showcased');
        });
    }
};
