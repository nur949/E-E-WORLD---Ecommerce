<?php

/*
|--------------------------------------------------------------------------
| Admin panel resources
|--------------------------------------------------------------------------
| Every manageable content type is declared here. The generic
| Admin\ResourceController renders list, create and edit screens from these
| definitions.
|
| Field types: text, slug, textarea, richtext, image, file, number, toggle,
| select, belongs, icon, datetime, email, url, list, keyvalue, gallery, money
*/

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.'];
$seo = [
    'meta_title' => ['type' => 'text', 'label' => 'SEO title', 'group' => 'SEO'],
    'meta_description' => ['type' => 'textarea', 'label' => 'SEO description', 'group' => 'SEO', 'rows' => 2],
];

return [

    'menu' => [
        'Catalogue' => ['products', 'categories', 'coupons'],
        'Customers' => ['customers', 'return-requests', 'reviews', 'stock-alerts', 'subscribers'],
        'Storefront' => ['sliders', 'testimonials', 'store-locations', 'pages', 'faqs'],
    ],

    'resources' => [

        'products' => [
            'model' => App\Models\Product::class,
            'title' => 'Products', 'singular' => 'Product', 'icon' => 'cap',
            'search' => ['name', 'sku', 'short_description'],
            'filter' => 'category_id',
            'order' => ['sort_order', 'asc'],
            'view_url' => 'product',
            'export' => true,
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'category_id' => ['label' => 'Collection', 'type' => 'relation', 'relation' => 'category', 'attribute' => 'name'],
                'price' => ['label' => 'Price', 'type' => 'money'],
                'sale_price' => ['label' => 'Sale', 'type' => 'money'],
                'stock' => ['label' => 'Stock', 'type' => 'stock'],
                'is_featured' => ['label' => 'Featured', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Product name', 'rules' => 'required|max:200'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'category_id' => ['type' => 'belongs', 'label' => 'Collection', 'model' => App\Models\Category::class, 'display' => 'name', 'rules' => 'nullable|exists:categories,id', 'col' => 6],
                'sku' => ['type' => 'text', 'label' => 'SKU / product code', 'col' => 6],
                'price' => ['type' => 'money', 'label' => 'Regular price', 'rules' => 'required|numeric|min:0', 'col' => 4],
                'sale_price' => ['type' => 'money', 'label' => 'Sale price', 'rules' => 'nullable|numeric|min:0|lt:price', 'col' => 4, 'help' => 'Leave empty when not on sale.'],
                'stock' => ['type' => 'number', 'label' => 'Stock quantity', 'default' => 0, 'rules' => 'nullable|integer|min:0', 'col' => 4],
                'short_description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 3, 'help' => 'Shown next to the price on the product page.'],
                'description' => ['type' => 'richtext', 'label' => 'Full description'],
                'colors' => ['type' => 'list', 'label' => 'Colours', 'rows' => 4, 'col' => 6, 'help' => 'One per line. Optional swatch colour after a bar, for example: Navy|#1c2741'],
                'sizes' => ['type' => 'list', 'label' => 'Sizes', 'rows' => 4, 'col' => 6, 'help' => 'One per line, for example: Adjustable, S/M, L/XL. Leave empty for one size.'],
                'features' => ['type' => 'list', 'label' => 'Highlights', 'help' => 'One highlight per line.'],
                'specifications' => ['type' => 'keyvalue', 'label' => 'Specifications', 'help' => 'Material, closure, crown, brim, care and so on.'],
                'image' => ['type' => 'image', 'label' => 'Main image', 'group' => 'Media', 'help' => 'Square image, at least 1000 x 1000 px.'],
                'hover_image' => ['type' => 'image', 'label' => 'Hover image', 'group' => 'Media', 'help' => 'Optional. Shown when the shopper hovers a product card.'],
                'gallery' => ['type' => 'gallery', 'label' => 'Gallery images', 'group' => 'Media'],
                'is_featured' => ['type' => 'toggle', 'label' => 'Featured on home page', 'default' => false, 'group' => 'Status'],
                'is_new' => ['type' => 'toggle', 'label' => 'New arrival', 'default' => true, 'group' => 'Status'],
                'is_limited' => ['type' => 'toggle', 'label' => 'Limited edition', 'default' => false, 'group' => 'Status', 'help' => 'Shown in the Limited Edition carousel.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'categories' => [
            'model' => App\Models\Category::class,
            'title' => 'Collections', 'singular' => 'Collection', 'icon' => 'layers',
            'search' => ['name'],
            'order' => ['sort_order', 'asc'],
            'view_url' => 'collection',
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'products_count' => ['label' => 'Products', 'type' => 'count', 'relation' => 'products'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Collection name', 'rules' => 'required|max:120'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline', 'help' => 'Short line shown on the collection banner.'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rows' => 4],
                'image' => ['type' => 'image', 'label' => 'Card image', 'group' => 'Media', 'help' => 'Shown on the home page collection cards.'],
                'banner' => ['type' => 'image', 'label' => 'Banner image', 'group' => 'Media', 'help' => 'Optional wide image for the collection page.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'coupons' => [
            'model' => App\Models\Coupon::class,
            'title' => 'Coupons', 'singular' => 'Coupon', 'icon' => 'tag',
            'search' => ['code'],
            'order' => ['id', 'desc'],
            'columns' => [
                'code' => ['label' => 'Code', 'type' => 'code'],
                'type' => ['label' => 'Type', 'type' => 'badge'],
                'value' => ['label' => 'Value'],
                'used_count' => ['label' => 'Used'],
                'expires_at' => ['label' => 'Expires', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'code' => ['type' => 'code_upper', 'label' => 'Coupon code', 'rules' => 'required|max:40|alpha_dash', 'col' => 6, 'help' => 'Letters, numbers, dashes. Saved in capitals.'],
                'type' => ['type' => 'select', 'label' => 'Discount type', 'options' => ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount'], 'default' => 'percent', 'col' => 6],
                'value' => ['type' => 'money', 'label' => 'Discount value', 'rules' => 'required|numeric|min:0', 'col' => 4],
                'min_order' => ['type' => 'money', 'label' => 'Minimum order', 'rules' => 'nullable|numeric|min:0', 'col' => 4],
                'max_discount' => ['type' => 'money', 'label' => 'Maximum discount', 'rules' => 'nullable|numeric|min:0', 'col' => 4, 'help' => 'Optional cap for percentage coupons.'],
                'usage_limit' => ['type' => 'number', 'label' => 'Usage limit', 'default' => null, 'col' => 6, 'help' => 'Leave 0 or empty for unlimited.'],
                'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'col' => 6, 'group' => 'Schedule'],
                'expires_at' => ['type' => 'datetime', 'label' => 'Expires', 'col' => 6, 'group' => 'Schedule'],
                'is_active' => $active + ['group' => 'Schedule'],
            ],
        ],

        'sliders' => [
            'model' => App\Models\Slider::class,
            'title' => 'Hero slides', 'singular' => 'Slide', 'icon' => 'image',
            'search' => ['title'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'eyebrow' => ['label' => 'Small heading'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'help' => 'Shown above the title, for example PREMIUM HEADWEAR & QUALITY.'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:120'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline', 'help' => 'Letter-spaced line under the title.'],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
                'button_text' => ['type' => 'text', 'label' => 'Button text', 'col' => 6],
                'button_url' => ['type' => 'text', 'label' => 'Button link', 'col' => 6, 'help' => 'For example /shop'],
                'script_text' => ['type' => 'text', 'label' => 'Handwritten accent', 'help' => 'Optional script text on the image, for example Style Meets Quality.'],
                'image' => ['type' => 'image', 'label' => 'Image', 'group' => 'Media', 'help' => 'Wide photo, 2000 x 1000 px or larger. Keep the subject on the right.'],
                'mobile_image' => ['type' => 'image', 'label' => 'Mobile image', 'group' => 'Media', 'help' => 'Optional portrait version.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'testimonials' => [
            'model' => App\Models\Testimonial::class,
            'title' => 'Reviews', 'singular' => 'Review', 'icon' => 'star',
            'search' => ['name', 'quote'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'location' => ['label' => 'Location'],
                'rating' => ['label' => 'Rating'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:120', 'col' => 6],
                'location' => ['type' => 'text', 'label' => 'Location', 'col' => 6],
                'quote' => ['type' => 'textarea', 'label' => 'Review', 'rules' => 'required|max:1000', 'rows' => 4],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '5 stars', 4 => '4 stars', 3 => '3 stars'], 'default' => 5],
                'image' => ['type' => 'image', 'label' => 'Photo', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'pages' => [
            'model' => App\Models\Page::class,
            'title' => 'Pages', 'singular' => 'Page', 'icon' => 'file-text',
            'search' => ['title', 'content'],
            'order' => ['title', 'asc'],
            'view_url' => 'page',
            'protect_delete' => 'is_system',
            'columns' => [
                'title' => ['label' => 'Title'],
                'slug' => ['label' => 'URL', 'type' => 'code'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:160'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'title', 'lock' => 'is_system'],
                'subtitle' => ['type' => 'text', 'label' => 'Subtitle'],
                'content' => ['type' => 'richtext', 'label' => 'Content'],
                'image' => ['type' => 'image', 'label' => 'Header image', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
            ] + $seo,
        ],

        'faqs' => [
            'model' => App\Models\Faq::class,
            'title' => 'FAQs', 'singular' => 'FAQ', 'icon' => 'headset',
            'search' => ['question', 'answer'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'question' => ['label' => 'Question'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'question' => ['type' => 'text', 'label' => 'Question', 'rules' => 'required|max:250'],
                'answer' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'required', 'rows' => 5],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'subscribers' => [
            'model' => App\Models\Subscriber::class,
            'title' => 'Subscribers', 'singular' => 'Subscriber', 'icon' => 'mail',
            'search' => ['email'],
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'email' => ['label' => 'Email'],
                'created_at' => ['label' => 'Subscribed', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'required|email|max:160'],
                'is_active' => $active,
            ],
        ],

        'customers' => [
            'model' => App\Models\Customer::class,
            'title' => 'Customer accounts', 'singular' => 'Customer', 'icon' => 'users',
            'search' => ['name', 'phone', 'email'],
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Mobile'],
                'email' => ['label' => 'Email'],
                'orders_count' => ['label' => 'Orders', 'type' => 'count', 'relation' => 'orders'],
                'created_at' => ['label' => 'Joined', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Full name', 'rules' => 'required|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Mobile number', 'rules' => 'required|max:20', 'col' => 6, 'help' => 'Used to sign in.'],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:160'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rows' => 2],
                'city' => ['type' => 'text', 'label' => 'City / district', 'col' => 6],
                'area' => ['type' => 'select', 'label' => 'Delivery area', 'options' => ['' => 'Not set', 'inside' => 'Inside Dhaka', 'outside' => 'Outside Dhaka'], 'col' => 6],
                'is_active' => ['type' => 'toggle', 'label' => 'Can sign in', 'default' => true, 'group' => 'Status', 'help' => 'Turn off to block this account.'],
            ],
        ],

        'reviews' => [
            'model' => App\Models\Review::class,
            'title' => 'Product reviews', 'singular' => 'Review', 'icon' => 'star',
            'search' => ['name', 'comment', 'phone'],
            'filter_select' => ['is_approved', ['0' => 'Waiting', '1' => 'Approved']],
            'order' => ['id', 'desc'],
            'columns' => [
                'name' => ['label' => 'Customer'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'rating' => ['label' => 'Stars'],
                'comment' => ['label' => 'Review'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
                'is_approved' => ['label' => 'Approved', 'type' => 'toggle'],
            ],
            'fields' => [
                'product_id' => ['type' => 'belongs', 'label' => 'Product', 'model' => App\Models\Product::class, 'display' => 'name', 'rules' => 'required|exists:products,id'],
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:80', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'col' => 6],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'], 'default' => 5],
                'comment' => ['type' => 'textarea', 'label' => 'Review', 'rules' => 'required|max:1500', 'rows' => 5],
                'is_approved' => ['type' => 'toggle', 'label' => 'Approved (visible on the site)', 'default' => true, 'group' => 'Status'],
            ],
        ],

        'stock-alerts' => [
            'model' => App\Models\StockAlert::class,
            'title' => 'Restock alerts', 'singular' => 'Restock alert', 'icon' => 'clock',
            'search' => ['contact'],
            'filter' => 'product_id',
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'contact' => ['label' => 'Phone or email'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'created_at' => ['label' => 'Requested', 'type' => 'date'],
                'is_notified' => ['label' => 'Notified', 'type' => 'toggle'],
            ],
            'fields' => [
                'product_id' => ['type' => 'belongs', 'label' => 'Product', 'model' => App\Models\Product::class, 'display' => 'name', 'rules' => 'required|exists:products,id'],
                'contact' => ['type' => 'text', 'label' => 'Phone or email', 'rules' => 'required|max:120'],
                'is_notified' => ['type' => 'toggle', 'label' => 'Customer notified', 'default' => false],
            ],
        ],

        'return-requests' => [
            'model' => App\Models\ReturnRequest::class,
            'title' => 'Returns and exchanges', 'singular' => 'Request', 'icon' => 'refresh',
            'search' => ['order_number', 'name', 'phone'],
            'filter_select' => ['status', App\Models\ReturnRequest::STATUSES],
            'order' => ['id', 'desc'],
            'columns' => [
                'order_number' => ['label' => 'Order', 'type' => 'code'],
                'name' => ['label' => 'Customer'],
                'phone' => ['label' => 'Phone'],
                'type' => ['label' => 'Type', 'type' => 'badge'],
                'reason' => ['label' => 'Reason'],
                'status' => ['label' => 'Status', 'type' => 'badge'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
            ],
            'fields' => [
                'order_number' => ['type' => 'text', 'label' => 'Order number', 'rules' => 'required|max:30', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'required|max:20', 'col' => 6],
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:120', 'col' => 6],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['exchange' => 'Exchange', 'return' => 'Return'], 'col' => 6],
                'reason' => ['type' => 'text', 'label' => 'Reason', 'rules' => 'required|max:200'],
                'details' => ['type' => 'textarea', 'label' => 'Customer details', 'rows' => 4],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => App\Models\ReturnRequest::STATUSES, 'default' => 'new', 'group' => 'Handling'],
                'admin_note' => ['type' => 'textarea', 'label' => 'Private note', 'rows' => 4, 'group' => 'Handling'],
            ],
        ],

        'store-locations' => [
            'model' => App\Models\StoreLocation::class,
            'title' => 'Store locations', 'singular' => 'Store', 'icon' => 'map-pin',
            'search' => ['name', 'address'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Phone'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Store name', 'rules' => 'required|max:120'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'required', 'rows' => 2],
                'hours' => ['type' => 'textarea', 'label' => 'Opening hours', 'rows' => 3, 'help' => 'One line per schedule, for example: Sat to Thu: 11 AM to 9 PM'],
                'off_day' => ['type' => 'text', 'label' => 'Weekly off day', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'col' => 6],
                'map_url' => ['type' => 'url', 'label' => 'Google Maps link', 'help' => 'Used for the Get directions button.'],
                'image' => ['type' => 'image', 'label' => 'Store photo', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],
    ],
];
