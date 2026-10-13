<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Support\Cart;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.site', function ($view) {
            $view->with([
                'navCollections' => Category::active()->withCount(['products' => fn ($q) => $q->active()])->get(['id', 'name', 'slug', 'image']),
                'cartCount' => Cart::count(),
                'shopper' => auth('customer')->user(),
                'searchPopular' => collect(preg_split('/\r\n|\r|\n|,/', (string) setting('search_popular')))->map(fn ($t) => trim($t))->filter()->take(8)->values(),
                // Plain arrays only: the cache refuses to unserialize Eloquent models.
                'searchTrending' => collect(\Illuminate\Support\Facades\Cache::remember('search_trending_v2', 600, fn () => \App\Models\Product::active()->with('category')->orderByDesc('sold')->take(4)->get()
                    ->map(fn ($p) => ['name' => $p->name, 'url' => route('product', $p->slug), 'image' => media($p->image), 'price' => money($p->final_price), 'category' => $p->category?->name])->all())),
                'hasStores' => \App\Models\StoreLocation::where('is_active', true)->exists(),
            ]);
        });

        View::composer('layouts.admin', function ($view) {
            $view->with([
                'pendingOrders' => Order::where('status', 'pending')->count(),
                'unreadMessages' => ContactMessage::where('is_read', false)->count(),
                'navBadges' => [
                    'return-requests' => \App\Models\ReturnRequest::where('status', 'new')->count(),
                    'reviews' => \App\Models\Review::where('is_approved', false)->count(),
                    'stock-alerts' => \App\Models\StockAlert::where('is_notified', false)->count(),
                ],
            ]);
        });
    }
}
