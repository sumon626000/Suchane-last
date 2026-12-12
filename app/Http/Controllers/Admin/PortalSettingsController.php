<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizedValues;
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
        if ($request->boolean('emergency_contacts_present')) {
            $contacts = $request->input('emergency_contacts', []);
            if (is_array($contacts)) {
                foreach ($contacts as &$contact) {
                    if (is_array($contact) && is_string($contact[0] ?? null)) {
                        $contact[0] = LocalizedValues::normalizeDigits(trim($contact[0]));
                    }
                }
                unset($contact);
            }
            $request->merge(['emergency_contacts' => $contacts]);
        }
        $data = $request->validate([
            'home_gallery_enabled' => ['sometimes', 'required', 'boolean'],
            'home_gallery_autoplay' => ['sometimes', 'required', 'boolean'],
            'home_gallery_interval' => ['sometimes', 'required', 'integer', 'between:3,30'],
            'home_social_enabled' => ['sometimes', 'required', 'boolean'],
            'home_video_enabled' => ['sometimes', 'required', 'boolean'],
            'home_video_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'home_video_label_bn' => ['sometimes', 'nullable', 'string', 'max:160'],
            'home_video_label_en' => ['sometimes', 'nullable', 'string', 'max:160'],
            'linkedin_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'x_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'emergency_contacts' => ['sometimes', 'array', 'max:50'],
            'emergency_contacts.*' => ['required', 'array', 'size:3'],
            'emergency_contacts.*.0' => ['required', 'string', 'regex:/^\+?[0-9]{3,15}$/D'],
            'emergency_contacts.*.1' => ['required', 'string', 'max:160'],
            'emergency_contacts.*.2' => ['required', 'string', 'max:160'],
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
        if (isset($data['emergency_contacts'])) {
            $data['emergency_contacts'] = array_values($data['emergency_contacts']);
        }
        foreach ($data as $key => $value) {
            $rows[] = ['key' => $key, 'value' => json_encode($value, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('portal_settings')->upsert($rows, ['key'], ['value', 'updated_at']);

        return to_route('portal-admin.settings.edit')->with('success', __('portal.saved'));
    }
}
