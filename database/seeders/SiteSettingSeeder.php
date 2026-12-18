<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::firstOrCreate([], [
            'site_name' => 'Not Defteri',
            'tagline' => 'Fikirler, notlar ve keşifler',
            'site_description' => 'Yazılım, üretkenlik ve günlük hayattan notlar paylaşan örnek bir blog.',
            'meta_title' => 'Not Defteri | Fikirler, deneyimler ve öğrenilenler',
            'meta_description' => 'Yazılım, üretkenlik ve yeni keşiflerden doğan yazıları Not Defteri’nde okuyun.',
            'meta_keywords' => 'blog, yazılım, üretkenlik, notlar, öğrenme',
            'geo_region' => 'Istanbul',
            'geo_locality' => 'İstanbul',
            'geo_country' => 'TR',
            'geo_latitude' => 41.0082000,
            'geo_longitude' => 28.9784000,
            'about_eyebrow' => 'KISACA BEN',
            'about_title' => 'Merakla başlayan bir yolculuk.',
            'about_intro' => 'Bu örnek sayfada fikirlerimizi, öğrendiklerimizi ve burada paylaşmak istediklerimizi anlatıyoruz.',
            'about_story_title' => 'Selam, ben bu sayfanın yazarıyım.',
            'about_content' => '<p>Not Defteri; yazılım, üretkenlik ve gündelik hayattaki küçük keşifleri bir araya getiren örnek bir kişisel blogdur.</p><p>Bu metni yönetim panelindeki <strong>Site ayarları</strong> bölümünden kendi içeriğinizle değiştirebilirsiniz.</p>',
        ]);

        SiteSetting::clearCache();
    }
}
