<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@eeworld.com.bd'], [
            'name' => 'E&E Admin',
            'password' => env('SEED_ADMIN_PASSWORD') ?: Str::password(16),
            'role' => 'admin',
        ]);

        $this->settings();
        $this->catalogue();
        $this->content();
        $this->call(CatalogueExpansionSeeder::class);
        $this->call(PhotoRefreshSeeder::class);

        Cache::forget('site_settings');
    }

    protected function settings(): void
    {
        $settings = [
            'site_name' => 'E&E World',
            'site_tagline' => 'Premium headwear, made in Bangladesh',
            'logo' => 'uploads/seed/logo.png',
            'logo_light' => 'uploads/seed/logo-light.png',
            'announcement' => 'Free delivery across Bangladesh on orders over Tk 2,500. Cash on delivery available.',
            'currency_symbol' => 'Tk',
            'shipping_inside_dhaka' => '70',
            'shipping_outside_dhaka' => '130',
            'free_shipping_min' => '2500',
            'delivery_time' => 'Inside Dhaka 1 to 2 days, outside Dhaka 3 to 5 days.',
            'low_stock_threshold' => '5',
            'bkash_enabled' => '1',
            'bkash_number' => '01700000000',
            'bkash_instructions' => 'Send the total amount to our bKash personal number using Send Money, then enter the transaction ID below.',
            'checkout_note' => 'By placing this order you agree to our terms. Our team will call to confirm your order before dispatch.',
            'feature_1_title' => 'International Standard', 'feature_1_text' => 'Built for global standards',
            'feature_2_title' => 'Premium Quality', 'feature_2_text' => 'Durable. Comfortable. Reliable.',
            'feature_3_title' => 'Fast and Reliable Shipping', 'feature_3_text' => 'Delivery across Bangladesh',
            'feature_4_title' => 'Ethical Production', 'feature_4_text' => 'Made in Bangladesh',
            'home_products_count' => '8',
            'home_featured_title' => 'The Signature Edit',
            'home_new_title' => 'New Arrivals',
            'home_story_title' => 'E&E World',
            'home_story_text' => "E&E World was born from a simple idea: to create headwear that combines international quality, modern design and everyday comfort.\nWe believe in long-term relationships, not just sales. Because your trust is our biggest value.",
            'home_story_image' => 'uploads/seed/story.jpg',
            'home_story_script' => 'Proudly Made in Bangladesh',
            'home_quality_title' => 'Crafted to last. Designed to be worn.',
            'home_quality_text' => 'Structured crowns, reinforced stitching, breathable sweatbands and embroidery that holds its shape, wash after wash.',
            'home_quality_image' => 'uploads/seed/hero.jpg',
            'newsletter_title' => 'Join the E&E World list',
            'newsletter_text' => 'New drops, restocks and members-only offers. No spam, ever.',
            'phone' => '+880 1700 000000',
            'email' => 'hello@eeworld.com.bd',
            'order_email' => 'hello@eeworld.com.bd',
            'whatsapp' => '8801700000000',
            'address' => 'Dhaka, Bangladesh',
            'business_hours' => 'Saturday to Thursday, 10:00 AM to 8:00 PM',
            'facebook' => 'https://facebook.com/',
            'instagram' => 'https://instagram.com/',
            'meta_title' => 'E&E World | Premium Caps and Headwear in Bangladesh',
            'meta_description' => 'Shop premium caps from E&E World. Classic, trucker, snapback and fitted caps built to international standards. Cash on delivery across Bangladesh.',
            'og_image' => 'uploads/seed/hero.jpg',
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    protected function catalogue(): void
    {
        $collections = [
            ['Classic', 'cat-classic', 'The everyday six-panel, refined.', 'Clean six-panel silhouettes in premium cotton twill with tonal embroidery. The cap you reach for every day.'],
            ['Trucker', 'cat-trucker', 'Breathable mesh, bold front.', 'Structured fronts with breathable mesh backs and woven patch branding. Built for heat, made for the road.'],
            ['Snap', 'cat-snap', 'Flat brim, high crown, snap back.', 'High-profile snapbacks with crisp brims and two-tone colourways. Adjustable, structured and confident.'],
            ['Elite', 'cat-elite', 'Premium fabrics, quiet luxury.', 'Our finest caps: brushed wool blends, leather straps and tonal 3D embroidery. Understated and exceptionally made.'],
            ['Flex', 'cat-flex', 'Stretch fit, no strap.', 'Stretch-fit caps that hug without a strap. A seamless back and a fit that moves with you.'],
            ['Combo', 'cat-combo', 'Curated sets, better value.', 'Hand-picked bundles of our bestsellers in complementary colours. Perfect for gifting or building your rotation.'],
        ];

        $variants = [
            'Classic' => [['Classic Cap', 'Black', 'Navy', 'Stone'], ['Classic Washed Cap', 'Charcoal', 'Olive'], ['Classic Logo Cap', 'Navy', 'White']],
            'Trucker' => [['Trucker Cap', 'Black and Cream|#e9e1cf', 'Navy and White|#1c2741'], ['Mountain Trucker', 'Olive and Sand|#55603f'], ['Patch Trucker', 'Black', 'Grey']],
            'Snap' => [['Snap Two-Tone', 'Navy and Red|#1c2741', 'Black and White|#141414'], ['Snap Heritage', 'Black', 'Navy'], ['Snap Varsity', 'Burgundy', 'Navy']],
            'Elite' => [['Elite Wool Cap', 'Grey', 'Charcoal'], ['Elite Leather Strap', 'Black', 'Navy'], ['Elite Tonal', 'Stone', 'Black']],
            'Flex' => [['Flex Fit Cap', 'Black', 'Navy'], ['Flex Performance', 'Grey', 'Black'], ['Flex Stealth', 'Black']],
            'Combo' => [['Weekend Combo (2 caps)', 'Black and Navy|#1c2741'], ['Signature Combo (3 caps)', 'Assorted|#6b7280'], ['Trucker Duo', 'Olive and Black|#55603f']],
        ];

        $prices = ['Classic' => 850, 'Trucker' => 950, 'Snap' => 1050, 'Elite' => 1650, 'Flex' => 1150, 'Combo' => 1990];
        $sizes = ['Flex' => ['S/M', 'L/XL']];

        foreach ($collections as $i => [$name, $img, $tagline, $desc]) {
            $cat = Category::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'tagline' => $tagline,
                'description' => $desc,
                'image' => "uploads/seed/$img.jpg",
                'sort_order' => $i,
                'is_active' => true,
            ]);

            foreach ($variants[$name] as $j => $v) {
                $title = array_shift($v);
                $base = $prices[$name] + $j * 100;
                Product::updateOrCreate(['slug' => Str::slug($title)], [
                    'category_id' => $cat->id,
                    'name' => $title,
                    'sku' => 'EE-'.strtoupper(substr($name, 0, 3)).'-'.str_pad((string) ($j + 1), 3, '0', STR_PAD_LEFT),
                    'short_description' => $desc,
                    'description' => '<p>'.$desc.'</p><p>Every E&amp;E World cap is cut, stitched and finished to international standards, then checked by hand before it leaves our workshop.</p>',
                    'price' => $base,
                    'sale_price' => $j === 0 ? $base - 150 : null,
                    'stock' => [24, 12, 3][$j],
                    'colors' => $v,
                    'sizes' => $sizes[$name] ?? ['Adjustable'],
                    'features' => ['Premium cotton twill crown', 'Reinforced stitching on every panel', 'Breathable moisture-wicking sweatband', 'Signature E&E embroidery'],
                    'specifications' => [
                        ['label' => 'Material', 'value' => $name === 'Elite' ? 'Wool blend' : ($name === 'Trucker' ? 'Cotton twill front, polyester mesh back' : '100% cotton twill')],
                        ['label' => 'Closure', 'value' => $name === 'Flex' ? 'Stretch fit' : ($name === 'Snap' ? 'Plastic snapback' : 'Adjustable strap')],
                        ['label' => 'Crown', 'value' => 'Structured, mid profile'],
                        ['label' => 'Care', 'value' => 'Spot clean with a damp cloth'],
                    ],
                    'image' => "uploads/seed/$img.jpg",
                    'is_featured' => $j === 0,
                    'is_new' => $j !== 2,
                    'is_active' => true,
                    'sort_order' => $j,
                    'sold' => [18, 9, 4][$j],
                ]);
            }
        }

        Coupon::updateOrCreate(['code' => 'WELCOME10'], [
            'type' => 'percent', 'value' => 10, 'min_order' => 1000, 'max_discount' => 300, 'is_active' => true,
        ]);
    }

    protected function content(): void
    {
        Slider::updateOrCreate(['title' => 'E&E World'], [
            'eyebrow' => 'Premium headwear & quality',
            'tagline' => 'International standard | Precision fit | Uncompromising quality',
            'text' => "More than just a cap, it's a statement of style, quality and confidence.",
            'button_text' => 'Explore collection',
            'button_url' => '/shop',
            'script_text' => 'Style Meets Quality',
            'image' => 'uploads/seed/hero.jpg',
            'sort_order' => 0,
        ]);

        $reviews = [
            ['Tanvir Ahmed', 'Dhaka', 'The stitching and the fit are on another level. Feels like an international brand at a fair price.'],
            ['Nusrat Jahan', 'Chattogram', 'Bought the Signature Combo as a gift. Packaging was beautiful and delivery took two days.'],
            ['Rafiul Islam', 'Sylhet', 'My Elite cap still looks brand new after months of daily wear. Will buy again.'],
        ];
        foreach ($reviews as $i => [$name, $loc, $quote]) {
            Testimonial::updateOrCreate(['name' => $name], ['location' => $loc, 'quote' => $quote, 'rating' => 5, 'sort_order' => $i]);
        }

        $pages = [
            'our-story' => ['Our Story', 'Born in Bangladesh, built for the world.', '<p>E&amp;E World was born from a simple idea: to create headwear that combines international quality, modern design and everyday comfort.</p><p>Every cap starts with carefully chosen fabric and ends with a hand inspection. In between are dozens of small decisions, from the curve of the brim to the density of the embroidery, that add up to a cap you will want to wear every day.</p><h3>What we believe</h3><ul><li>Quality you can feel in the hand.</li><li>Fair, ethical production in Bangladesh.</li><li>Long-term relationships, not just sales.</li></ul><p>Because your trust is our biggest value.</p>'],
            'quality' => ['Quality', 'International standard, from fabric to finish.', '<p>We build every E&amp;E World cap to the standards expected by global brands.</p><h3>Materials</h3><p>Premium cotton twill, wool blends and breathable mesh, sourced for colour fastness and durability.</p><h3>Construction</h3><p>Reinforced six-panel construction, taped seams, structured fronts and moisture-wicking sweatbands.</p><h3>Inspection</h3><p>Every cap is checked by hand for stitching, symmetry and finish before it is packed.</p>'],
            'contact' => ['Contact', 'We are here to help.', null],
            'shipping-policy' => ['Shipping Policy', null, '<p>We deliver across Bangladesh.</p><ul><li>Inside Dhaka: 1 to 2 working days.</li><li>Outside Dhaka: 3 to 5 working days.</li></ul><p>Delivery charges are shown at checkout. Our team calls to confirm every order before dispatch.</p>'],
            'return-policy' => ['Return and Exchange Policy', null, '<p>If your cap arrives damaged or is not what you ordered, contact us within 3 days of delivery and we will exchange it at no cost.</p><p>Items must be unworn, with original tags and packaging.</p>'],
            'privacy-policy' => ['Privacy Policy', null, '<p>We only collect the information needed to process and deliver your order: your name, phone number, address and optional email. We never sell your data.</p>'],
            'terms-and-conditions' => ['Terms and Conditions', null, '<p>By placing an order on this website you agree to provide accurate delivery information and to receive a confirmation call from our team. Prices and availability may change without notice.</p>'],
        ];
        foreach ($pages as $slug => [$title, $subtitle, $content]) {
            Page::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'subtitle' => $subtitle, 'content' => $content,
                'is_system' => true, 'is_active' => true,
                'image' => in_array($slug, ['our-story', 'quality']) ? 'uploads/seed/story.jpg' : null,
            ]);
        }

        $faqs = [
            ['How long does delivery take?', 'Inside Dhaka orders arrive in 1 to 2 working days. Outside Dhaka orders take 3 to 5 working days.'],
            ['Do you offer cash on delivery?', 'Yes. Cash on delivery is available everywhere in Bangladesh. You can also pay in advance with bKash.'],
            ['How do I choose my size?', 'Most of our caps have an adjustable strap that fits head sizes from 54 to 61 cm. Flex caps come in S/M (54 to 57 cm) and L/XL (58 to 61 cm).'],
            ['Can I exchange a cap?', 'Yes. Contact us within 3 days of delivery if there is any problem with your order and we will arrange an exchange.'],
            ['Do you take bulk or corporate orders?', 'Yes. We produce custom caps for teams, events and brands. Send us a message with your quantity and design.'],
        ];
        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort_order' => $i]);
        }
    }
}
