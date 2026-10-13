<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $counted = fn () => Order::whereNotIn('status', Order::RELEASED);
        $monthStart = now()->startOfMonth();
        $low = (int) setting('low_stock_threshold', 5);

        $kpis = [
            ['label' => 'Sales this month', 'value' => money($counted()->where('created_at', '>=', $monthStart)->sum('total')), 'icon' => 'cash', 'url' => route('admin.orders.index')],
            ['label' => 'Orders today', 'value' => number_format(Order::whereDate('created_at', today())->count()), 'icon' => 'receipt', 'url' => route('admin.orders.index')],
            ['label' => 'Pending orders', 'value' => number_format(Order::where('status', 'pending')->count()), 'icon' => 'clock', 'url' => route('admin.orders.index', ['status' => 'pending'])],
            ['label' => 'Active products', 'value' => number_format(Product::where('is_active', true)->count()), 'icon' => 'cap', 'url' => route('admin.resource.index', 'products')],
            ['label' => 'Low or out of stock', 'value' => number_format(Product::where('stock', '<=', $low)->count()), 'icon' => 'alert', 'url' => route('admin.resource.index', 'products')],
            ['label' => 'Unread messages', 'value' => number_format(ContactMessage::where('is_read', false)->count()), 'icon' => 'mail', 'url' => route('admin.messages.index')],
        ];

        // Last 14 days of orders and revenue.
        $from = today()->subDays(13);
        $rows = $counted()->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, COUNT(*) c, SUM(total) t')->groupBy('d')->get()->keyBy('d');
        $chart = collect(range(0, 13))->map(function ($i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);
            $r = $rows->get($day->toDateString());
            return ['label' => $day->format('d M'), 'orders' => (int) ($r->c ?? 0), 'revenue' => (float) ($r->t ?? 0)];
        });

        $statusCounts = Order::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return view('admin.dashboard', [
            'kpis' => $kpis,
            'chart' => $chart,
            'statusCounts' => $statusCounts,
            'orders' => Order::latest()->take(8)->get(),
            'lowStock' => Product::where('stock', '<=', $low)->orderBy('stock')->take(6)->get(),
            'topSellers' => Product::where('sold', '>', 0)->orderByDesc('sold')->take(5)->get(),
        ]);
    }
}
