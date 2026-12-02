<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccessRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $timestamp = now();

        DB::table('roles')->upsert([
            ['code' => 'admin', 'label_bn' => 'অ্যাডমিন', 'label_en' => 'Administrator', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['code' => 'student', 'label_bn' => 'শিক্ষার্থী', 'label_en' => 'Student', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['code' => 'trainer', 'label_bn' => 'প্রশিক্ষক', 'label_en' => 'Trainer', 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['code'], ['label_bn', 'label_en', 'updated_at']);
    }
}
