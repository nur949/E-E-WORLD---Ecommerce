<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Adds two collections, 20 products and the promotion settings.
 * Safe to run more than once: rows are matched by slug or key.
 */
class CatalogueExpansionSeeder extends Seeder
{
    public function run(): void
    {
        $heritage = Category::updateOrCreate(['slug' => 'heritage-series'], [
            'name' => 'Heritage Series',
            'tagline' => 'Deep tones, small runs.',
            'description' => 'Rich, moody colourways in brushed cotton with tonal embroidery. Made in limited numbers and never restocked in the same shade.',
            'image' => 'uploads/seed/p-heritage-maroon.jpg',
            'sort_order' => 6,
            'is_active' => true,
        ]);
        $monsoon = Category::updateOrCreate(['slug' => 'monsoon-series'], [
            'name' => 'Monsoon Series',
            'tagline' => 'Breathable caps for heavy air.',
            'description' => 'Trucker caps with quick-dry mesh backs and woven patches, built for humid days and long rides.',
            'image' => 'uploads/seed/p-monsoon-rust.jpg',
            'sort_order' => 7,
            'is_active' => true,
        ]);
        $cat = fn (string $slug) => Category::where('slug', $slug)->value('id');

        // [name, image, category id, price, sale, stock, colours, sizes, limited, featured, sold, short description]
        $rows = [
            ['Heritage Maroon', 'p-heritage-maroon', $heritage->id, 1890, 1690, 14, ['Maroon|#5e1a22'], ['Adjustable'], true, true, 22, 'Brushed maroon crown over a jet black brim, finished with raised tonal embroidery.'],
            ['Heritage Forest', 'p-heritage-forest', $heritage->id, 1890, null, 9, ['Forest|#2f4a36'], ['Adjustable'], true, false, 15, 'Forest green crown with a tan brim. A quiet colour that pairs with everything.'],
            ['Heritage Midnight Gold', 'p-heritage-midnight', $heritage->id, 2090, null, 6, ['Midnight|#1c2741'], ['Adjustable'], true, true, 27, 'Midnight navy with a mustard gold brim. Our most requested Heritage shade.'],
            ['Heritage Rust', 'p-heritage-rust', $heritage->id, 1890, 1590, 4, ['Rust|#9a4a22'], ['Adjustable'], true, false, 11, 'Burnt rust crown and black brim, inspired by old brick and late sun.'],
            ['Monsoon Teal Patch Trucker', 'p-monsoon-teal', $monsoon->id, 1150, null, 20, ['Olive|#55603f'], ['Adjustable'], false, false, 8, 'Olive cotton front, quick-dry mesh back and a teal woven patch.'],
            ['Monsoon Rust Patch Trucker', 'p-monsoon-rust', $monsoon->id, 1150, 990, 18, ['Olive|#55603f'], ['Adjustable'], false, true, 19, 'Our bestselling trucker with a rust orange patch. Light, airy and tough.'],
            ['Monsoon Indigo Patch Trucker', 'p-monsoon-indigo', $monsoon->id, 1150, null, 16, ['Olive|#55603f'], ['Adjustable'], false, false, 6, 'Indigo patch on an olive front with a breathable sand mesh back.'],
            ['Monsoon Sage Trucker', 'p-monsoon-sage', $monsoon->id, 1090, null, 0, ['Olive|#55603f'], ['Adjustable'], false, false, 12, 'Sage patch, soft structured front. Currently sold out, join the restock list.'],
            ['Snap Pitch Green', 'p-snap-green', $cat('snap'), 1190, null, 15, ['Green and White|#2f7a45'], ['Adjustable'], false, false, 9, 'Stadium green crown with a crisp white flat brim and snap closure.'],
            ['Snap Plum Night', 'p-snap-plum', $cat('snap'), 1190, 1050, 12, ['Plum|#4b3567'], ['Adjustable'], false, false, 7, 'Deep plum crown with a black brim. Bold without being loud.'],
            ['Snap Teal Sunset', 'p-snap-teal', $cat('snap'), 1190, null, 10, ['Teal and Orange|#2f6b6b'], ['Adjustable'], false, true, 14, 'Teal crown, sunset orange brim. Made for summer weekends.'],
            ['Classic Wine', 'p-classic-wine', $cat('classic'), 890, null, 25, ['Wine|#6d1f2f'], ['Adjustable'], false, false, 16, 'The everyday six-panel in a rich wine red with white embroidery.'],
            ['Classic Bottle Green', 'p-classic-bottle', $cat('classic'), 890, null, 22, ['Bottle Green|#1f5a3b'], ['Adjustable'], false, false, 10, 'Bottle green cotton twill, curved brim, adjustable strap.'],
            ['Classic Ocean Blue', 'p-classic-ocean', $cat('classic'), 890, 790, 30, ['Ocean Blue|#2b6fa8'], ['Adjustable'], false, false, 13, 'Bright ocean blue for sunny days. Light, breathable and easy to wear.'],
            ['Earth Tones Duo', 'p-combo-earth', $cat('combo'), 2090, 1890, 10, ['Olive and Brown|#55603f'], ['Adjustable'], false, false, 5, 'Two caps in warm earth tones, packed in our gift box.'],
            ['Forest Trio', 'p-combo-forest', $cat('combo'), 2990, 2590, 7, ['Assorted Greens|#3f5b3a'], ['Adjustable'], false, false, 4, 'Three green truckers in different shades. Best value for a full rotation.'],
            ['Elite Sand Tonal', 'p-elite-bronze', $cat('elite'), 1790, null, 8, ['Sand|#b8a07a'], ['Adjustable'], false, false, 6, 'Wool blend crown in warm sand with tonal 3D embroidery and a leather strap.'],
            ['Elite Graphite Night', 'p-elite-graphite', $cat('elite'), 1990, null, 5, ['Graphite|#2a2d33'], ['Adjustable'], true, false, 9, 'Graphite black wool blend with blacked out embroidery. Limited run.'],
            ['Flex Ocean Two-Tone', 'p-flex-ocean', $cat('flex'), 1250, null, 14, ['Ocean and Navy|#2b6fa8'], ['S/M', 'L/XL'], false, false, 7, 'Stretch fit cap with an ocean blue crown and navy brim. No strap, no fuss.'],
            ['Flex Ember', 'p-flex-ember', $cat('flex'), 1250, 1090, 11, ['Charcoal and Orange|#3a3d42'], ['S/M', 'L/XL'], false, false, 10, 'Charcoal stretch fit crown with an ember orange brim.'],
        ];

        foreach ($rows as $i => [$name, $img, $catId, $price, $sale, $stock, $colors, $sizes, $limited, $featured, $sold, $short]) {
            Product::updateOrCreate(['slug' => Str::slug($name)], [
                'category_id' => $catId,
                'name' => $name,
                'sku' => 'EE-'.strtoupper(substr(Str::slug($name, ''), 0, 3)).'-'.str_pad((string) (100 + $i), 3, '0', STR_PAD_LEFT),
                'short_description' => $short,
                'description' => '<p>'.e($short).'</p><p>Every E&amp;E World cap is cut, stitched and finished to international standards, then checked by hand before it leaves our workshop.</p>',
                'price' => $price,
                'sale_price' => $sale,
                'stock' => $stock,
                'colors' => $colors,
                'sizes' => $sizes,
                'features' => ['Structured six-panel crown', 'Reinforced stitching on every panel', 'Moisture-wicking sweatband', 'Signature E&E embroidery'],
                'specifications' => [
                    ['label' => 'Material', 'value' => str_contains($name, 'Trucker') ? 'Cotton twill front, polyester mesh back' : (str_contains($name, 'Elite') ? 'Wool blend' : '100% brushed cotton twill')],
                    ['label' => 'Closure', 'value' => str_contains($name, 'Flex') ? 'Stretch fit' : (str_contains($name, 'Snap') ? 'Snapback' : 'Adjustable strap')],
                    ['label' => 'Crown', 'value' => 'Structured, mid profile'],
                    ['label' => 'Care', 'value' => 'Spot clean with a damp cloth'],
                ],
                'image' => "uploads/seed/$img.jpg",
                'is_featured' => $featured,
                'is_new' => true,
                'is_limited' => $limited,
                'is_active' => true,
                'sort_order' => $i,
                'sold' => $sold,
            ]);
        }

        $settings = [
            'announcement_link_text' => 'Buy 2, save 5%',
            'announcement_link_url' => '/shop',
            'flash_sale_show' => '0',
            'flash_sale_label' => 'Flash sale',
            'flash_sale_title' => 'Up to 15% off the Heritage drop',
            'flash_sale_ends_at' => now()->addDays(7)->setTime(23, 59)->format('Y-m-d\TH:i'),
            'flash_sale_url' => '/shop?sale=1',
            'flash_sale_button' => 'Shop the sale',
            'bulk_discount_enabled' => '1',
            'bulk_discount_tiers' => "2:5\n3:10",
            'marquee_show' => '1',
            'marquee_text' => 'Made in Bangladesh | International standard | Cash on delivery nationwide | Easy 3 day exchange',
            'search_popular' => "Trucker cap\nSnapback\nBlack cap\nLimited edition\nFlex fit\nNavy",
            'size_guide' => '<p>Measure around your head just above the eyebrows and ears.</p><ul><li><strong>Adjustable caps:</strong> fit 54 to 61 cm.</li><li><strong>Flex S/M:</strong> 54 to 57 cm.</li><li><strong>Flex L/XL:</strong> 58 to 61 cm.</li></ul><p>Between sizes? Choose the larger Flex size.</p>',
            'home_tabs_title' => 'Trending now',
            'home_collections_title' => 'Explore the collections',
            'home_collections_text' => 'Every series, a different character.',
            'home_limited_title' => 'The Limited Edition',
            'home_limited_text' => 'Small runs in deep colours. Once they are gone, they are gone.',
            'home_stores_title' => 'Visit our stores',
        ];
        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('site_settings');
    }
}
