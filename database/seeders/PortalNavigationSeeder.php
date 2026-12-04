<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PortalNavigationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['home', 'প্রচ্ছদ', 'Home', '/', null],
            ['about', 'আমাদের সম্পর্কে', 'About Us', '/about', null],
            ['services', 'আমাদের সেবা', 'Our Services', '/services', null],
            ['notices', 'নোটিশ', 'Notices', '/notices', null],
            ['courses', 'কোর্স', 'Courses', '/courses', null],
            ['branches', 'আমাদের শাখাসমূহ', 'Our Branches', '/branches', null],
            ['downloads', 'ডাউনলোড', 'Downloads', '/downloads', null],
            ['resources', 'তথ্য ও নীতিমালা', 'Information and Policies', null, null],
            ['policies', 'আইন/বিধি/নীতিমালা', 'Laws, Rules and Policies', '/policies', 'resources'],
            ['partners', 'PTH (সহযোগী প্রতিষ্ঠান)', 'PTH (Partner Institutions)', '/partners', 'resources'],
            ['research', 'রিসার্চ এন্ড স্টাডিজ', 'Research and Studies', '/research', 'resources'],
            ['charter', 'সিটিজেনস চার্টার', 'Citizen Charter', '/citizens-charter', 'resources'],
            ['certificates', 'সনদ সংক্রান্ত', 'Certificates', null, null],
            ['issuance', 'সনদ প্রদান', 'Certificate Issuance', '/certificate-issuance', 'certificates'],
            ['verification', 'সনদ যাচাই ও ডাউনলোড', 'Certificate Verification and Downloads', '/certificate-information', 'certificates'],
            ['gallery', 'গ্যালারি', 'Gallery', '/gallery', null],
            ['certificate-showcase', 'সনদ গ্যালারি', 'Certificate Gallery', '/certificate-showcase', null],
            ['contact', 'যোগাযোগ', 'Contact', '/contact', null],
            ['rules', 'বিধিমালা', 'Rules and Policies', '/policies', null],
        ];

        DB::transaction(function () use ($items): void {
            foreach ($items as $position => [$code, $bangla, $english, $destination, $parent]) {
                $parentId = $parent ? DB::table('portal_menu_items')->where('code', $parent)->value('id') : null;
                DB::table('portal_menu_items')->insertOrIgnore([
                    'code' => $code, 'label_bn' => $bangla, 'label_en' => $english, 'destination' => $destination,
                    'parent_id' => $parentId, 'position' => $position * 10, 'is_visible' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('permissions')->insertOrIgnore([
                'code' => 'portal.manage', 'label_bn' => 'ওয়েবসাইট পরিচালনা', 'label_en' => 'Manage website',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
                'permission_id' => DB::table('permissions')->where('code', 'portal.manage')->value('id'),
            ]);
        });
    }
}
