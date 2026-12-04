<?php

namespace App\Console\Commands;

use App\Models\PortalEntry;
use App\Support\PortalSection;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

#[Signature('portal:import-demo
    {--refresh-management : Refresh the names and roles of previously imported public management profiles}
    {--refresh-branches : Refresh the contact details for the four original public branches}')]
#[Description('Load publicly displayed Suchana media into the local demo portal')]
class ImportDemoPortalMedia extends Command
{
    private const array BranchContacts = [
        'demo-sylhet' => ['সিলেট শাখা', 'Sylhet Branch', 'সিলেট', 'sylhet', '01789085420', 'https://maps.app.goo.gl/e7knawd7uNxvF3Nr7?g_st=ac'],
        'demo-chattogram' => ['চট্টগ্রাম শাখা', 'Chattogram Branch', 'জামাল খান, চট্টগ্রাম ৪০০০', 'Jamal Khan, Chattogram 4000', '01700000010', 'https://www.google.com/maps/search/?api=1&query=Jamal%20Khan%2C%20Chattogram%204000'],
        'demo-rajshahi' => ['রাজশাহী শাখা', 'Rajshahi Branch', 'সাহেব বাজার, রাজশাহী ৬১০০', 'Shaheb Bazar, Rajshahi 6100', '01700000020', 'https://www.google.com/maps/search/?api=1&query=Shaheb%20Bazar%2C%20Rajshahi%206100'],
        'demo-khulna' => ['খুলনা শাখা', 'Khulna Branch', 'শিববাড়ি, খুলনা ৯১০০', 'Shibbari, Khulna 9100', '01700000030', 'https://www.google.com/maps/search/?api=1&query=Shibbari%2C%20Khulna%209100'],
    ];

    private const array Media = [
        ['branding', 'suchana-logo', '/portal-media/6', 'সূচনা লোগো', 'Suchana logo'],
        ['branding', 'sfdb-logo', '/portal-media/7', 'এসএফডিবি লোগো', 'SFDB logo'],
        ['branding', 'apple-touch-icon', '/images/pwa/apple-touch-icon.png', 'সূচনা অ্যাপ আইকন', 'Suchana app icon'],
        ['banners', 'demo-campus', '/portal-media/1', 'সূচনার প্রশিক্ষণ কার্যক্রম', 'Training at Suchana'],
        ['gallery', 'demo-gallery-01', '/portal-media/15', 'সূচনার গ্যালারি', 'Suchana gallery'],
        ['gallery', 'demo-gallery-02', '/portal-media/16', 'প্রশিক্ষণ ক্লাস', 'Training class'],
        ['gallery', 'demo-gallery-03', '/portal-media/17', 'গ্যালারির ছবি', 'Gallery photo'],
        ['gallery', 'demo-gallery-04', '/portal-media/18', 'ক্লাসরুম', 'Classroom'],
        ['gallery', 'demo-gallery-05', '/portal-media/19', 'শিক্ষার্থীরা', 'Learners'],
        ['gallery', 'demo-gallery-06', '/portal-media/20', 'প্রশিক্ষণ ল্যাব', 'Training lab'],
        ['gallery', 'demo-gallery-07', '/portal-media/21', 'গ্যালারির আরেকটি ছবি', 'Another gallery photo'],
        ['gallery', 'demo-gallery-sylhet', '/portal-media/22', 'সিলেটের পরিচিত দৃশ্য', 'A landmark in Sylhet'],
        ['gallery', 'demo-gallery-khulna', '/portal-media/23', 'খুলনা শাখার প্রকাশিত ছবি', 'Photo from the Khulna branch listing'],
        ['gallery', 'demo-gallery-campus', '/portal-media/24', 'সূচনার প্রশিক্ষণ কার্যক্রম', 'Training at Suchana'],
        ['certificate-showcase', 'demo-certificate-english', '/images/certificates/demo-english.jpg', 'কর্মক্ষেত্রে ইংরেজি সনদের বিন্যাস', 'English for Work certificate design'],
        ['certificate-showcase', 'demo-certificate-japanese', '/images/certificates/demo-japanese.jpg', 'জাপানি ভাষা সনদের বিন্যাস', 'Japanese language certificate design'],
        ['certificate-showcase', 'demo-certificate-housekeeping', '/images/certificates/demo-housekeeping.jpg', 'হাউসকিপিং সনদের বিন্যাস', 'Housekeeping certificate design'],
        ['certificate-showcase', 'demo-certificate-entrepreneur', '/images/certificates/demo-entrepreneur.jpg', 'উদ্যোক্তা সনদের বিন্যাস', 'Entrepreneurship certificate design'],
        ['course-photo', 'demo-driving', '/portal-media/13', 'ড্রাইভিং প্রশিক্ষণ', 'Driving training'],
        ['course-photo', 'demo-training', '/portal-media/14', 'কম্পিউটার ও অফিস অ্যাপ্লিকেশন', 'Computer and Office Applications'],
        ['branch-photo', 'demo-sylhet', '/portal-media/2', 'সিলেট', 'Sylhet'],
        ['branch-photo', 'demo-chattogram', '/portal-media/3', 'চট্টগ্রাম শাখা', 'Chattogram branch'],
        ['branch-photo', 'demo-rajshahi', '/portal-media/4', 'রাজশাহী শাখা', 'Rajshahi branch'],
        ['branch-photo', 'demo-khulna', '/portal-media/5', 'খুলনা শাখা', 'Khulna branch'],
        ['management', 'demo-abdul-karim', '/portal-media/25', 'মো. আবদুল করিম', 'Md. Abdul Karim', 'চেয়ারম্যান', 'Chairman'],
        ['management', 'demo-rahim-uddin', '/portal-media/26', 'অধ্যাপক রহিম উদ্দিন', 'Prof. Rahim Uddin', 'ভাইস চেয়ারম্যান', 'Vice Chairman'],
        ['management', 'demo-shahidul-islam', '/portal-media/27', 'প্রকৌশলী শহিদুল ইসলাম', 'Engr. Shahidul Islam', 'ভাইস চেয়ারম্যান', 'Vice Chairman'],
        ['management', 'demo-saidul-sarker', '/portal-media/28', 'সাইদুল সরকার', 'Saidul Sarker', 'ব্যবস্থাপনা পরিচালক', 'Managing Director'],
        ['management', 'demo-trainer', '/portal-media/29', 'মো. ট্রেইনার', 'Md. Trainer', 'পরিচালক', 'Director'],
        ['management', 'demo-lima-begum', '/portal-media/30', 'লিমা বেগম', 'Lima begum', 'পরিচালক', 'Director'],
        ['management', 'demo-director-01', '/portal-media/31', 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'পরিচালক', 'Director'],
        ['management', 'demo-director-02', '/portal-media/32', 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'পরিচালক', 'Director'],
        ['management', 'demo-director-03', '/portal-media/33', 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'পরিচালক', 'Director'],
        ['management', 'demo-director-04', '/portal-media/34', 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'পরিচালক', 'Director'],
    ];

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Demo imports are available in the local environment only.');

            return self::FAILURE;
        }

        if ($this->option('refresh-branches')) {
            $refreshed = DB::transaction(function (): int {
                $count = 0;
                foreach (array_keys(self::BranchContacts) as $code) {
                    $count += DB::table('branches')->where('code', $code)->update($this->branchContact($code));
                }

                return $count;
            });
            $this->info("Refreshed {$refreshed} existing branches.");

            return self::SUCCESS;
        }

        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $refreshed = 0;
        $refreshManagement = $this->option('refresh-management');
        foreach (self::Media as $position => $item) {
            [$kind, $slug, $source, $titleBn, $titleEn] = $item;
            $section = PortalSection::from($kind);
            if ($refreshManagement && $section !== PortalSection::Management) {
                continue;
            }
            $existing = PortalEntry::query()->where('kind', $section->value)->where('slug', $slug)->first();
            if ($existing && $refreshManagement) {
                DB::transaction(function () use ($existing, $titleBn, $titleEn, $item): void {
                    $existing->update([
                        'title_bn' => $titleBn, 'title_en' => $titleEn, 'details' => array_replace($existing->details ?? [], [
                            'role_bn' => $item[5], 'role_en' => $item[6],
                            'organization_bn' => __('landing.institute', [], 'bn'),
                            'organization_en' => __('landing.institute', [], 'en'),
                        ]),
                    ]);
                    $existing->assets()->update(['alt_bn' => $titleBn, 'alt_en' => $titleEn]);
                });
                $refreshed++;

                continue;
            }
            if ($existing) {
                $skipped++;

                continue;
            }

            try {
                $response = Http::baseUrl('https://suchana.bd')->withoutRedirecting()->connectTimeout(4)->timeout(12)->get($source);
                $response->throw();
                $bytes = $response->body();
                $size = @getimagesizefromstring($bytes);
                $extension = match ($size['mime'] ?? null) {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => null,
                };
                if (! $extension || strlen($bytes) > 16_000_000 || $size[0] * $size[1] > 42_000_000 || ! @imagecreatefromstring($bytes)) {
                    throw new RuntimeException('The source did not return a usable image.');
                }

                $storageKey = 'demo/'.hash('sha256', $slug.$bytes).'.'.$extension;
                $disk = Storage::disk('portal_media');
                if (! $disk->put($storageKey, $bytes)) {
                    throw new RuntimeException('Could not store the image.');
                }

                try {
                    DB::transaction(function () use ($section, $slug, $titleBn, $titleEn, $item, $position, $storageKey, $size): void {
                        $entry = PortalEntry::create([
                            'kind' => $section, 'slug' => $slug, 'title_bn' => $titleBn, 'title_en' => $titleEn,
                            'position' => $position, 'published_at' => now(),
                            'details' => $section === PortalSection::Management ? [
                                'role_bn' => $item[5], 'role_en' => $item[6],
                                'organization_bn' => __('landing.institute', [], 'bn'),
                                'organization_en' => __('landing.institute', [], 'en'),
                            ] : null,
                        ]);
                        $entry->assets()->create(['storage_key' => $storageKey, 'media_type' => $size['mime'], 'alt_bn' => $titleBn, 'alt_en' => $titleEn]);

                        if ($section === PortalSection::CoursePhoto) {
                            DB::table('courses')->insertOrIgnore([
                                'code' => $slug, 'title_bn' => $titleBn, 'title_en' => $titleEn,
                                'summary_bn' => 'কোর্সের বিষয়, সময়সূচি ও ভর্তির তথ্য দেখুন।',
                                'summary_en' => 'View course topics, schedules and enrolment details.',
                                'position' => $position, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }

                        if ($section === PortalSection::BranchPhoto) {
                            DB::table('branches')->insertOrIgnore($this->branchContact($slug) + [
                                'code' => $slug, 'position' => $position, 'is_active' => true, 'created_at' => now(),
                            ]);
                        }
                    });
                } catch (Throwable $exception) {
                    if (! DB::table('portal_assets')->where('storage_key', $storageKey)->exists()) {
                        $disk->delete($storageKey);
                    }

                    throw $exception;
                }
                $imported++;
            } catch (Throwable $exception) {
                $this->warn("{$slug}: {$exception->getMessage()}");
                $failed++;
            }
        }

        $this->info("Imported {$imported}, kept {$skipped} existing, failed {$failed}.");
        if ($refreshManagement) {
            $this->info("Refreshed {$refreshed} existing management profiles.");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{name_bn:string, name_en:string, address_bn:string, address_en:string, phone:string, map_url:string, updated_at:Carbon} */
    private function branchContact(string $code): array
    {
        [$nameBn, $nameEn, $addressBn, $addressEn, $phone, $map] = self::BranchContacts[$code];

        return [
            'name_bn' => $nameBn, 'name_en' => $nameEn, 'address_bn' => $addressBn, 'address_en' => $addressEn,
            'phone' => $phone, 'map_url' => $map, 'updated_at' => now(),
        ];
    }
}
