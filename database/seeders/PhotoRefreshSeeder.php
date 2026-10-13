<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Setting;
use App\Models\Slider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Swaps the low resolution placeholders in large spots (hero, page headers,
 * banners, mega menu) for sharp stock photography (Unsplash licence, free for
 * commercial use). Safe to run more than once.
 */
class PhotoRefreshSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'home_story_image' => 'uploads/seed/photo-craft-embroidery.jpg',
            'home_quality_image' => 'uploads/seed/photo-mega-best.jpg',
            'page_hero_image' => 'uploads/seed/photo-page-shelf.jpg',
            'auth_image' => 'uploads/seed/photo-auth-bw.jpg',
            'og_image' => 'uploads/seed/photo-hero-street.jpg',
            'mega_new_image' => 'uploads/seed/photo-mega-new.jpg',
            'mega_best_image' => 'uploads/seed/photo-mega-best.jpg',
            'mega_limited_image' => 'uploads/seed/photo-mega-limited.jpg',
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Slider::where('title', 'E&E World')->update(['image' => 'uploads/seed/photo-hero-street.jpg', 'mobile_image' => 'uploads/seed/photo-m-hero-street.jpg']);
        Slider::updateOrCreate(['title' => 'After Dark'], [
            'eyebrow' => 'The Heritage drop',
            'tagline' => 'Deep tones | Small runs | Limited numbers',
            'text' => 'Brushed cotton, tonal embroidery and colours made for the evening. Once a shade is gone, it is gone.',
            'button_text' => 'Shop Heritage',
            'button_url' => '/collections/heritage-series',
            'script_text' => 'Limited Edition',
            'image' => 'uploads/seed/photo-hero-night.jpg',
            'mobile_image' => 'uploads/seed/photo-m-hero-night.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $banners = [
            'classic' => 'photo-coll-classic.jpg',
            'trucker' => 'photo-coll-trucker.jpg',
            'snap' => 'photo-auth-alt.jpg',
            'elite' => 'photo-coll-elite.jpg',
            'flex' => 'photo-coll-flex.jpg',
            'combo' => 'photo-mega-best.jpg',
            'heritage-series' => 'photo-hero-night.jpg',
            'monsoon-series' => 'photo-auth-bw.jpg',
        ];
        foreach ($banners as $slug => $file) {
            Category::where('slug', $slug)->update(['banner' => 'uploads/seed/'.$file]);
        }

        Cache::forget('site_settings');
    }
}
