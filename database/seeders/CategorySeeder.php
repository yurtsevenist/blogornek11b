<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Teknoloji',
            'Yazılım',
            'Kişisel Gelişim',
            'Kitaplar',
            'Yaşam',
            'Web Geliştirme',
            'Laravel',
            'PHP',
            'Yapay Zeka',
            'Tasarım',
            'Eğitim',
            'Bilim',
            'Sağlık',
            'Seyahat',
            'Finans',
            'Girişimcilik',
            'Verimlilik',
            'Sinema',
            'Oyun',
            'Fotoğrafçılık',
        ];

        foreach ($names as $name) {
            if (Category::where('name', $name)->exists()) {
                continue;
            }

            $baseSlug = Str::slug($name) ?: 'kategori';
            $slug = $baseSlug;
            $suffix = 2;
            while (Category::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            Category::create(['name' => $name, 'slug' => $slug]);
        }
    }
}
