<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'applications.review' => ['আবেদন পর্যালোচনা', 'Review applications', ['admin', 'branch-manager']],
            'payments.manage' => ['পেমেন্ট পরিচালনা', 'Manage payments', ['admin']],
        ] as $code => [$bn, $en, $roles]) {
            DB::table('permissions')->insertOrIgnore([
                'code' => $code, 'label_bn' => $bn, 'label_en' => $en, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $permission = DB::table('permissions')->where('code', $code)->value('id');
            foreach (DB::table('roles')->whereIn('code', $roles)->pluck('id') as $role) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
            }
        }
    }

    public function down(): void
    {
        $permissions = DB::table('permissions')->whereIn('code', ['applications.review', 'payments.manage']);
        $ids = (clone $permissions)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        $permissions->delete();
    }
};
