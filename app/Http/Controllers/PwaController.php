<?php

namespace App\Http\Controllers;

use App\Support\SiteLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PwaController extends Controller
{
    private const ANDROID_RELEASE = 'app/private/android/release/suchana-android.apk';

    public function install(): Response
    {
        return response()->view('pwa.install', [
            'androidAvailable' => is_file(storage_path(self::ANDROID_RELEASE)),
        ])->header('Cache-Control', 'private, no-cache');
    }

    public function downloadAndroid(): BinaryFileResponse
    {
        $path = storage_path(self::ANDROID_RELEASE);
        abort_unless(is_file($path), 404);

        return response()->download($path, 'suchana-android.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    public function manifest(Request $request): JsonResponse
    {
        $locale = SiteLanguage::fromPreference($request->query('lang')) ?? SiteLanguage::Bangla;
        $shortcutRoutes = ['courses' => 'courses.index', 'apply' => 'account.admission-selection', 'track' => 'applications.track'];
        $shortcuts = [];
        foreach ($shortcutRoutes as $key => $name) {
            $shortcuts[] = [
                'name' => __('pwa.'.$key, [], $locale->value),
                'url' => route($name, absolute: false),
                'icons' => [['src' => '/images/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']],
            ];
        }

        return response()->json([
            'id' => '/', 'scope' => '/', 'start_url' => '/',
            'name' => __('landing.institute', [], $locale->value), 'short_name' => __('pwa.name', [], $locale->value),
            'lang' => $locale->value, 'display' => 'standalone', 'background_color' => '#f4f8f4', 'theme_color' => '#087d34',
            'icons' => [
                ['src' => '/images/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/images/pwa/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/images/pwa/maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => $shortcuts,
        ])->withHeaders(['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function offline(): Response
    {
        return response()->view('pwa.offline')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function worker(): Response
    {
        $script = resource_path('js/service-worker.js');
        $files = [$script, resource_path('views/pwa/offline.blade.php'), lang_path('bn/pwa.php'), lang_path('en/pwa.php'),
            public_path('css/pwa.css'), public_path('js/pwa.js'), public_path('images/pwa/icon-192.png'),
            public_path('fonts/noto-sans-bengali/NotoSansBengali.ttf')];
        $version = substr(hash('sha256', implode('', array_map(fn (string $file): string => hash_file('sha256', $file), $files))), 0, 20);

        return response('const release = '.json_encode($version, JSON_THROW_ON_ERROR).";\n".file_get_contents($script))
            ->withHeaders(['Content-Type' => 'text/javascript; charset=UTF-8', 'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Service-Worker-Allowed' => '/']);
    }
}
