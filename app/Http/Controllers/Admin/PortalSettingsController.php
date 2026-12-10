<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalSettingsController extends Controller
{
    public function edit(): View
    {
        $settings = DB::table('portal_settings')->pluck('value', 'key')->map(fn ($value) => json_decode($value, true))->all();

        return view('portal-admin.settings', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_title_bn' => ['sometimes', 'nullable', 'string', 'max:200'],
            'hero_title_en' => ['sometimes', 'nullable', 'string', 'max:200'],
            'support_email' => ['required', 'email', 'max:254'],
            'default_theme' => ['required', 'in:light,dark'],
            'accent_color' => ['sometimes', 'required', 'in:green,blue,purple,teal'],
            'whatsapp_url' => ['nullable', 'url:http,https', 'max:2048'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:2048'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:2048'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:2048'],
            'chat_url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        $rows = [];
        foreach ($data as $key => $value) {
            $rows[] = ['key' => $key, 'value' => json_encode($value, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('portal_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return to_route('portal-admin.settings.edit')->with('success', __('portal.saved'));
    }
}
