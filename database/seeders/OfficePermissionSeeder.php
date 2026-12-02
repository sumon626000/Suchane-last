<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfficePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'office.access' => ['অফিস প্যানেলে প্রবেশ', 'Access office panel'],
            'accounts.manage' => ['অ্যাকাউন্ট ব্যবস্থাপনা', 'Manage accounts'],
            'audit.view' => ['কার্যক্রমের নথি দেখা', 'View audit history'],
            'reports.read' => ['প্রতিবেদন দেখা', 'Read reports'],
            'catalogue.manage' => ['প্রশিক্ষণ তালিকা পরিচালনা', 'Manage training catalogue'],
            'catalogue.branch' => ['নিজ শাখার প্রশিক্ষণ পরিচালনা', 'Manage assigned branch training'],
            'applications.review' => ['আবেদন পর্যালোচনা', 'Review applications'],
            'payments.manage' => ['পেমেন্ট পরিচালনা', 'Manage payments'],
            'certificates.manage' => ['সার্টিফিকেট পরিচালনা', 'Manage certificates'],
            'communications.manage' => ['যোগাযোগ পরিচালনা', 'Manage communications'],
            'operations.manage' => ['ব্যাকআপ ও সিস্টেম তদারকি', 'Manage backups and operations'],
        ];
        DB::transaction(function () use ($permissions): void {
            $now = now();
            DB::table('roles')->insertOrIgnore([
                ['code' => 'portal-editor', 'label_bn' => 'কনটেন্ট সম্পাদক', 'label_en' => 'Content editor', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'branch-manager', 'label_bn' => 'শাখা ব্যবস্থাপক', 'label_en' => 'Branch manager', 'created_at' => $now, 'updated_at' => $now],
            ]);
            foreach ($permissions as $code => [$labelBn, $labelEn]) {
                DB::table('permissions')->insertOrIgnore([
                    'code' => $code, 'label_bn' => $labelBn, 'label_en' => $labelEn, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $grants = [
                'admin' => array_keys($permissions),
                'portal-editor' => ['office.access', 'portal.manage'],
                'branch-manager' => ['office.access', 'accounts.manage', 'reports.read', 'catalogue.branch', 'applications.review'],
            ];
            $roleIds = DB::table('roles')->pluck('id', 'code');
            $permissionIds = DB::table('permissions')->pluck('id', 'code');
            foreach ($grants as $role => $codes) {
                foreach ($codes as $code) {
                    DB::table('permission_role')->insertOrIgnore(['role_id' => $roleIds[$role], 'permission_id' => $permissionIds[$code]]);
                }
            }
        });
    }
}
