<?php

/*
| Site settings, grouped into admin tabs. Field types match config/admin.php.
*/

return [

    'general' => [
        'title' => 'General', 'icon' => 'settings',
        'fields' => [
            'site_name' => ['type' => 'text', 'label' => 'Store name'],
            'site_tagline' => ['type' => 'text', 'label' => 'Tagline'],
            'logo' => ['type' => 'image', 'label' => 'Logo', 'help' => 'Dark logo on a transparent background. Also used as the browser favicon.'],
            'logo_light' => ['type' => 'image', 'label' => 'Logo for dark backgrounds', 'help' => 'Used in the header and footer.'],
            'page_hero_image' => ['type' => 'image', 'label' => 'Default page header image', 'help' => 'Photo behind page titles (shop, contact, FAQ and so on). Collections use their own image.'],
            'mega_new_image' => ['type' => 'image', 'label' => 'Shop menu: New in photo', 'help' => 'Feature tiles in the Shop dropdown menu.'],
            'mega_best_image' => ['type' => 'image', 'label' => 'Shop menu: Best sellers photo'],
            'mega_limited_image' => ['type' => 'image', 'label' => 'Shop menu: Limited edition photo'],
            'search_popular' => ['type' => 'textarea', 'label' => 'Popular searches', 'rows' => 4, 'help' => 'One search term per line. Shown when the search box opens.'],
            'auth_image' => ['type' => 'image', 'label' => 'Sign in page background', 'help' => 'Large photo behind the sign in and sign up card. Defaults to the home page craft banner image.'],
        ],
    ],

    'store' => [
        'title' => 'Store and checkout', 'icon' => 'bag',
        'fields' => [
            'currency_symbol' => ['type' => 'text', 'label' => 'Currency symbol', 'default' => 'Tk', 'help' => 'For example Tk or BDT.'],
            'shipping_inside_dhaka' => ['type' => 'number', 'label' => 'Delivery charge inside Dhaka', 'default' => 70],
            'shipping_outside_dhaka' => ['type' => 'number', 'label' => 'Delivery charge outside Dhaka', 'default' => 130],
            'free_shipping_min' => ['type' => 'number', 'label' => 'Free delivery from order value', 'default' => 0, 'help' => '0 turns free delivery off.'],
            'delivery_time' => ['type' => 'text', 'label' => 'Delivery time text', 'help' => 'For example: Inside Dhaka 1 to 2 days, outside Dhaka 3 to 5 days.'],
            'low_stock_threshold' => ['type' => 'number', 'label' => 'Low stock warning at', 'default' => 5],
            'bkash_enabled' => ['type' => 'toggle', 'label' => 'Accept bKash (send money) payments', 'default' => false],
            'bkash_number' => ['type' => 'text', 'label' => 'bKash number', 'help' => 'Customers send money here, then enter the transaction ID at checkout.'],
            'bkash_instructions' => ['type' => 'textarea', 'label' => 'bKash instructions', 'rows' => 3],
            'pay_show_nagad' => ['type' => 'toggle', 'label' => 'Show Nagad logo in footer', 'default' => false, 'help' => 'Only switch on payment logos for methods you actually accept.'],
            'pay_show_rocket' => ['type' => 'toggle', 'label' => 'Show Rocket logo in footer', 'default' => false],
            'pay_show_cards' => ['type' => 'toggle', 'label' => 'Show Visa and Mastercard logos in footer', 'default' => false],
            'order_email' => ['type' => 'email', 'label' => 'New order notification email', 'help' => 'Every new order and message is emailed here.'],
            'checkout_note' => ['type' => 'textarea', 'label' => 'Note under the order button', 'rows' => 2],
        ],
    ],

    'promotions' => [
        'title' => 'Promotions', 'icon' => 'zap',
        'sections' => [
            'announce' => ['label' => 'Announcement bar', 'fields' => [
                'announcement' => ['type' => 'text', 'label' => 'Message', 'help' => 'Thin bar above the header. Leave empty to hide.'],
                'announcement_link_text' => ['type' => 'text', 'label' => 'Link text', 'help' => 'For example: Shop the offer'],
                'announcement_link_url' => ['type' => 'text', 'label' => 'Link URL', 'help' => 'For example /shop?sale=1'],
            ]],
            'flash' => ['label' => 'Flash sale strip', 'fields' => [
                'flash_sale_show' => ['type' => 'toggle', 'label' => 'Show flash sale strip', 'default' => false],
                'flash_sale_title' => ['type' => 'text', 'label' => 'Headline', 'help' => 'For example: Up to 30% off selected caps'],
                'flash_sale_label' => ['type' => 'text', 'label' => 'Small label', 'help' => 'For example: Flash sale'],
                'flash_sale_ends_at' => ['type' => 'datetime', 'label' => 'Ends at (Dhaka time)', 'help' => 'Shows a live countdown. The strip hides itself when time runs out.'],
                'flash_sale_url' => ['type' => 'text', 'label' => 'Button link', 'help' => 'For example /shop?sale=1'],
                'flash_sale_button' => ['type' => 'text', 'label' => 'Button text', 'default' => 'Shop now'],
            ]],
            'bulk' => ['label' => 'Buy more, save more', 'fields' => [
                'bulk_discount_enabled' => ['type' => 'toggle', 'label' => 'Enable quantity discount', 'default' => false],
                'bulk_discount_tiers' => ['type' => 'textarea', 'label' => 'Tiers', 'rows' => 3, 'help' => 'One per line as quantity:percent. Example: 2:5 then 3:10 means 5% off for 2 caps, 10% off for 3 or more.'],
            ]],
            'marquee' => ['label' => 'Scrolling text strip', 'fields' => [
                'marquee_show' => ['type' => 'toggle', 'label' => 'Show scrolling strip', 'default' => true],
                'marquee_text' => ['type' => 'text', 'label' => 'Text', 'help' => 'Repeats across the screen. Separate phrases with a vertical bar |.'],
            ]],
            'product' => ['label' => 'Product page', 'fields' => [
                'size_guide' => ['type' => 'richtext', 'label' => 'Size guide', 'help' => 'Opens from a link on every product page. Leave empty to hide.'],
                'reviews_auto_approve' => ['type' => 'toggle', 'label' => 'Publish customer reviews without approval', 'default' => false],
            ]],
        ],
    ],

    'home' => [
        'title' => 'Home page', 'icon' => 'home',
        'sections' => [
            'collections' => ['label' => 'Collections carousel', 'fields' => [
                'home_collections_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_collections_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Explore the collections'],
                'home_collections_text' => ['type' => 'text', 'label' => 'Sub heading', 'default' => 'Every series, a different character.'],
            ]],
            'features' => ['label' => 'Promise bar', 'fields' => [
                'home_features_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'feature_1_title' => ['type' => 'text', 'label' => 'Item 1 title'],
                'feature_1_text' => ['type' => 'text', 'label' => 'Item 1 text'],
                'feature_2_title' => ['type' => 'text', 'label' => 'Item 2 title'],
                'feature_2_text' => ['type' => 'text', 'label' => 'Item 2 text'],
                'feature_3_title' => ['type' => 'text', 'label' => 'Item 3 title'],
                'feature_3_text' => ['type' => 'text', 'label' => 'Item 3 text'],
                'feature_4_title' => ['type' => 'text', 'label' => 'Item 4 title'],
                'feature_4_text' => ['type' => 'text', 'label' => 'Item 4 text'],
            ]],
            'products' => ['label' => 'Trending tabs', 'fields' => [
                'home_tabs_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_tabs_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Trending now'],
                'home_products_count' => ['type' => 'number', 'label' => 'Products per tab', 'default' => 12],
            ]],
            'featured' => ['label' => 'Signature edit', 'fields' => [
                'home_featured_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_featured_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'The Signature Edit'],
            ]],
            'limited' => ['label' => 'Limited edition carousel', 'fields' => [
                'home_limited_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_limited_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'The Limited Edition'],
                'home_limited_text' => ['type' => 'text', 'label' => 'Sub heading', 'default' => 'Small runs. Numbered pieces. Once they are gone, they are gone.'],
            ]],
            'stores' => ['label' => 'Store locations', 'fields' => [
                'home_stores_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_stores_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Visit our stores'],
            ]],
            'story' => ['label' => 'Our story block', 'fields' => [
                'home_story_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_story_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_story_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 4],
                'home_story_image' => ['type' => 'image', 'label' => 'Image'],
                'home_story_script' => ['type' => 'text', 'label' => 'Handwritten accent'],
            ]],
            'quality' => ['label' => 'Craft banner', 'fields' => [
                'home_quality_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_quality_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_quality_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 3],
                'home_quality_image' => ['type' => 'image', 'label' => 'Background image'],
            ]],
            'reviews' => ['label' => 'Reviews', 'fields' => [
                'home_reviews_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
            ]],
            'newsletter' => ['label' => 'Newsletter', 'fields' => [
                'home_newsletter_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'newsletter_title' => ['type' => 'text', 'label' => 'Heading'],
                'newsletter_text' => ['type' => 'text', 'label' => 'Text'],
            ]],
        ],
    ],

    'contact' => [
        'title' => 'Contact', 'icon' => 'phone',
        'fields' => [
            'phone' => ['type' => 'text', 'label' => 'Phone'],
            'email' => ['type' => 'email', 'label' => 'Email'],
            'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp number', 'help' => 'Digits with country code, for example 8801712345678. Shows a floating WhatsApp button.'],
            'address' => ['type' => 'textarea', 'label' => 'Address', 'rows' => 2],
            'business_hours' => ['type' => 'text', 'label' => 'Business hours'],
            'map_embed' => ['type' => 'textarea', 'label' => 'Google Maps embed URL', 'rows' => 2, 'help' => 'Only the src link from the Google Maps embed code.'],
        ],
    ],

    'social' => [
        'title' => 'Social media', 'icon' => 'globe',
        'fields' => [
            'facebook' => ['type' => 'url', 'label' => 'Facebook'],
            'instagram' => ['type' => 'url', 'label' => 'Instagram'],
            'youtube' => ['type' => 'url', 'label' => 'YouTube'],
            'tiktok' => ['type' => 'url', 'label' => 'TikTok'],
        ],
    ],

    'seo' => [
        'title' => 'SEO and tracking', 'icon' => 'chart',
        'fields' => [
            'meta_title' => ['type' => 'text', 'label' => 'Default page title'],
            'meta_description' => ['type' => 'textarea', 'label' => 'Default description', 'rows' => 3],
            'og_image' => ['type' => 'image', 'label' => 'Social share image', 'help' => '1200 x 630 px.'],
            'ga_id' => ['type' => 'text', 'label' => 'Google Analytics ID', 'help' => 'For example G-XXXXXXX.'],
            'fb_pixel_id' => ['type' => 'text', 'label' => 'Facebook Pixel ID'],
        ],
    ],
];
