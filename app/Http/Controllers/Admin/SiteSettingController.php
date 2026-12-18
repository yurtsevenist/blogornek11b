<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\BlogHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SiteSettingController extends Controller
{
    public function edit()
    {
        $this->authorizeAdmin();

        return view('admin.site-settings.edit', ['settings' => SiteSetting::current()]);
    }

    public function update(Request $request)
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'site_description' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'geo_region' => ['nullable', 'string', 'max:100'],
            'geo_locality' => ['nullable', 'string', 'max:100'],
            'geo_country' => ['nullable', 'string', 'size:2'],
            'geo_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'geo_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'about_eyebrow' => ['nullable', 'string', 'max:255'],
            'about_title' => ['nullable', 'string', 'max:255'],
            'about_intro' => ['nullable', 'string', 'max:1000'],
            'about_story_title' => ['nullable', 'string', 'max:255'],
            'about_content' => ['nullable', 'string', 'max:30000'],
        ]);

        $settings = SiteSetting::current();
        unset($data['logo'], $data['og_image']);

        foreach (['logo' => 'logo_path', 'og_image' => 'og_image_path'] as $input => $column) {
            if ($request->hasFile($input)) {
                if ($settings->{$column}) {
                    Storage::disk('public')->delete($settings->{$column});
                }
                $data[$column] = $request->file($input)->store('site', 'public');
            }
        }

        $data['about_content'] = BlogHtml::sanitize($data['about_content'] ?? '');
        $settings->fill($data)->save();
        SiteSetting::clearCache();

        return redirect()->route('admin.site-settings.edit')->with('success', 'Site ayarları kaydedildi.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->role === 'yönetici', 403);
    }
}
