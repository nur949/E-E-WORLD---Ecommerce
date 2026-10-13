<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Slider;
use App\Models\StoreLocation;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public const SORTS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'popular' => 'Best selling',
        'rating' => 'Top rated',
    ];

    public function home()
    {
        $tabs = $this->tabs();
        $firstKey = array_key_first($tabs);

        return view('site.home', [
            'sliders' => Slider::active()->get(),
            'collections' => Category::active()->withCount(['products' => fn ($q) => $q->active()])->get(),
            'tabs' => $tabs,
            'firstTab' => $firstKey,
            'firstTabProducts' => $firstKey ? $this->tabQuery($tabs[$firstKey])->take($this->tabLimit())->get() : collect(),
            'featured' => Product::active()->where('is_featured', true)->with('category')->orderBy('sort_order')->latest('id')->take(8)->get(),
            'limited' => Product::active()->where('is_limited', true)->with('category')->latest('id')->take(10)->get(),
            'testimonials' => Testimonial::active()->take(9)->get(),
            'stores' => StoreLocation::active()->take(6)->get(),
            'story' => Page::where('slug', 'our-story')->where('is_active', true)->first(),
        ]);
    }

    /**
     * Home page product tabs. Each tab has a label, a query and a "view all" URL.
     * Empty tabs are dropped so the strip only shows what has products.
     */
    protected function tabs(): array
    {
        $tabs = [
            'new' => ['label' => 'New arrivals', 'scope' => fn (Builder $q) => $q->where('is_new', true)->latest('id'), 'url' => route('shop', ['sort' => 'newest'])],
            'best' => ['label' => 'Best sellers', 'scope' => fn (Builder $q) => $q->where('sold', '>', 0)->orderByDesc('sold'), 'url' => route('shop', ['sort' => 'popular'])],
            'sale' => ['label' => 'On sale', 'scope' => fn (Builder $q) => $q->whereNotNull('sale_price')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'price')->latest('id'), 'url' => route('shop', ['sale' => 1])],
            'limited' => ['label' => 'Limited edition', 'scope' => fn (Builder $q) => $q->where('is_limited', true)->latest('id'), 'url' => route('shop', ['limited' => 1])],
        ];
        foreach (Category::active()->get() as $c) {
            $tabs['c-'.$c->slug] = ['label' => $c->name, 'scope' => fn (Builder $q) => $q->where('category_id', $c->id)->orderBy('sort_order')->latest('id'), 'url' => route('collection', $c->slug)];
        }
        foreach ($tabs as $key => &$tab) {
            $tab['count'] = $this->tabQuery($tab)->count();
        }
        unset($tab);
        return array_filter($tabs, fn ($t) => $t['count'] > 0);
    }

    protected function tabQuery(array $tab): Builder
    {
        $q = Product::active()->with('category');
        ($tab['scope'])($q);
        return $q;
    }

    protected function tabLimit(): int
    {
        return min(max((int) setting('home_products_count', 12), 4), 24);
    }

    /** AJAX: product grid for one home page tab. */
    public function tab(string $key)
    {
        $tabs = $this->tabs();
        abort_unless(isset($tabs[$key]), 404);
        $products = $this->tabQuery($tabs[$key])->take($this->tabLimit())->get();
        return response()->json([
            'html' => view('site.partials.product-grid', compact('products'))->render(),
            'url' => $tabs[$key]['url'],
            'count' => $tabs[$key]['count'],
        ]);
    }

    public function shop(Request $request, ?string $slug = null)
    {
        $category = $slug ? Category::where('slug', $slug)->where('is_active', true)->firstOrFail() : null;

        $query = Product::active()->with('category');
        if ($category) {
            $query->where('category_id', $category->id);
        }
        if ($q = mb_substr(trim((string) $request->get('q')), 0, 60)) {
            $query->search($q);
        }
        if ($color = $request->get('color')) {
            $query->where('colors', 'like', '%'.str_replace(['%', '_'], '', $color).'%');
        }
        if ($request->filled('min')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) >= ?', [(float) $request->get('min')]);
        }
        if ($request->filled('max')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) <= ?', [(float) $request->get('max')]);
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }
        if ($request->boolean('sale')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')->where('sale_price', '>', 0);
        }
        if ($request->boolean('limited')) {
            $query->where('is_limited', true);
        }

        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'featured';
        match ($sort) {
            'newest' => $query->latest('id'),
            'price-asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price-desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'popular' => $query->orderByDesc('sold')->orderByDesc('views'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'),
        };

        $products = $query->paginate(16)->withQueryString();

        // AJAX filtering, sorting and "load more": cards plus the pieces of the page that depend on the filters.
        if ($request->ajax() || $request->boolean('ajax')) {
            $products->appends(['ajax' => null]);
            return response()->json([
                'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => $products->currentPage() > 1])->render(),
                'total' => $products->total(),
                'next' => $products->nextPageUrl(),
                'label' => $products->total().' '.\Illuminate\Support\Str::plural('product', $products->total()),
                'hero' => view('site.partials.shop-hero', ['category' => $category])->render(),
                'active' => view('site.partials.shop-active')->render(),
                'title' => ($category ? ($category->meta_title ?: $category->name.' Caps') : 'Shop All Caps').' | '.setting('site_name', 'E&E World'),
            ]);
        }

        // Colour facet: group "Navy and Red" under "Navy", most common first.
        $colors = Product::active()->whereNotNull('colors')->pluck('colors')->flatten()
            ->map(function ($c) {
                [$name, $hex] = array_pad(array_map('trim', explode('|', (string) $c, 2)), 2, null);
                $base = trim(preg_split('/\s+and\s+/i', $name)[0]);
                return $base === '' ? null : ['name' => $base, 'hex' => $hex && ! str_contains(strtolower($name), ' and ') ? $hex : color_hex($base)];
            })
            ->filter()->groupBy(fn ($c) => strtolower($c['name']))
            ->map(fn ($g) => $g->first() + ['count' => $g->count()])
            ->sortByDesc('count')->values();

        return view('site.shop', [
            'category' => $category,
            'products' => $products,
            'collections' => Category::active()->withCount(['products' => fn ($q) => $q->active()])->get(),
            'colors' => $colors,
            'sorts' => self::SORTS,
            'sort' => $sort,
        ]);
    }

    public function product(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'images'])->firstOrFail();
        $product->increment('views');

        $related = Product::active()->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->orderByRaw('category_id = ? desc', [$product->category_id]))
            ->orderByDesc('is_featured')->latest('id')->take(4)->get();

        $reviews = $product->approvedReviews()->take(20)->get();
        $breakdown = $product->approvedReviews()->selectRaw('rating, COUNT(*) c')->groupBy('rating')->pluck('c', 'rating');

        return view('site.product', compact('product', 'related', 'reviews', 'breakdown'));
    }

    /** AJAX: compact product view for the quick view modal. */
    public function quick(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'images'])->firstOrFail();
        return view('site.partials.quick-view', compact('product'));
    }

    /** AJAX: cards for a list of product ids (wishlist and recently viewed). */
    public function byIds(Request $request)
    {
        $ids = collect(explode(',', (string) $request->get('ids')))->map(fn ($i) => (int) $i)->filter()->unique()->take(40);
        $products = Product::active()->with('category')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $ids->search($p->id))->values();
        return response()->json([
            'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => true])->render(),
            'count' => $products->count(),
        ]);
    }

    public function wishlist()
    {
        return view('site.wishlist');
    }

    /** Live search suggestions for the header search box. */
    public function suggest(Request $request)
    {
        $q = mb_substr(trim((string) $request->get('q')), 0, 60);
        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'collections' => [], 'total' => 0]);
        }
        $base = Product::active()->search($q);
        $total = (clone $base)->count();
        $products = $base->with('category')->orderByDesc('sold')->take(6)->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'url' => route('product', $p->slug),
                'image' => media($p->image),
                'price' => money($p->final_price),
                'old_price' => $p->on_sale ? money($p->price) : null,
                'category' => $p->category?->name,
                'in_stock' => $p->in_stock,
            ]);
        $like = '%'.addcslashes($q, '%_\\').'%';
        $collections = Category::active()->where('name', 'like', $like)->withCount(['products' => fn ($p) => $p->active()])->take(4)->get()
            ->map(fn ($c) => ['name' => $c->name, 'url' => route('collection', $c->slug), 'count' => $c->products_count]);
        return response()->json([
            'products' => $products,
            'collections' => $collections,
            'total' => $total,
            'all' => route('shop', ['q' => $q]),
        ]);
    }
}
