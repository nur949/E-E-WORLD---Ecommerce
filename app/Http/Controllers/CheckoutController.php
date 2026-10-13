<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $customer = $request->user('customer');
        $area = $request->old('area', $customer?->area ?: 'inside') === 'outside' ? 'outside' : 'inside';
        $totals = Cart::totals($area);
        if ($totals['lines']->isEmpty()) {
            return redirect()->route('cart');
        }
        return view('site.checkout', $totals + ['area' => $area, 'customer' => $customer]);
    }

    public function place(Request $request)
    {
        $bkash = setting('bkash_enabled') === '1';
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:160',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:80',
            'area' => 'required|in:inside,outside',
            'note' => 'nullable|string|max:1000',
            'payment_method' => 'required|in:cod'.($bkash ? ',bkash' : ''),
            'transaction_id' => 'nullable|required_if:payment_method,bkash|string|max:40',
        ], [
            'transaction_id.required_if' => 'Please enter your bKash transaction ID.',
        ]);

        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid Bangladeshi mobile number, for example 01712345678.']);
        }

        $order = DB::transaction(function () use ($data, $phone, $request) {
            $totals = Cart::totals($data['area']);
            if ($totals['lines']->isEmpty()) {
                return null;
            }

            // Lock the rows so two customers cannot buy the last item at the same time.
            $products = Product::whereIn('id', $totals['lines']->pluck('product.id'))->lockForUpdate()->get()->keyBy('id');
            $needed = $totals['lines']->groupBy(fn ($l) => $l->product->id)->map(fn ($g) => $g->sum('qty'));
            foreach ($needed as $id => $qty) {
                $p = $products->get($id);
                if (! $p || $p->stock < $qty) {
                    throw ValidationException::withMessages(['cart' => ($p?->name ?? 'An item').' only has '.max($p?->stock ?? 0, 0).' left in stock. Please update your bag.']);
                }
            }

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => $request->user('customer')?->id,
                'customer_name' => clean_dashes($data['customer_name']),
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'address' => clean_dashes($data['address']),
                'city' => $data['city'] ?? null,
                'area' => $data['area'],
                'note' => $data['note'] ?? null,
                'subtotal' => $totals['subtotal'],
                'shipping' => $totals['shipping'],
                'discount' => $totals['discount'],
                'bulk_discount' => $totals['bulk_discount'],
                'total' => $totals['total'],
                'coupon_code' => $totals['coupon']?->code,
                'payment_method' => $data['payment_method'],
                'transaction_id' => $data['payment_method'] === 'bkash' ? strtoupper(trim($data['transaction_id'])) : null,
                'status' => 'pending',
                'ip' => $request->ip(),
            ]);

            foreach ($totals['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->name,
                    'sku' => $line->product->sku,
                    'image' => $line->product->image,
                    'color' => $line->color,
                    'size' => $line->size,
                    'price' => $line->price,
                    'qty' => $line->qty,
                    'total' => $line->total,
                ]);
            }
            foreach ($needed as $id => $qty) {
                $products[$id]->decrement('stock', $qty, ['sold' => DB::raw('sold + '.(int) $qty)]);
            }
            if ($totals['coupon']) {
                Coupon::whereKey($totals['coupon']->id)->increment('used_count');
            }
            $order->histories()->create(['status' => 'pending', 'note' => 'Order placed on the website.']);

            return $order;
        });

        if (! $order) {
            return redirect()->route('cart');
        }

        Cart::clear();
        session(['last_order' => $order->order_number]);

        Notifier::send('New order '.$order->order_number.' ('.money($order->total).')', [
            'Order' => $order->order_number,
            'Customer' => $order->customer_name,
            'Phone' => $order->phone,
            'Address' => $order->address.' ('.($order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka').')',
            'Payment' => $order->payment_label.($order->transaction_id ? ' TrxID '.$order->transaction_id : ''),
            'Items' => $order->items->map(fn ($i) => $i->qty.' x '.$i->name.trim(' '.$i->color.' '.$i->size))->implode(', '),
            'Total' => money($order->total),
            'Admin link' => route('admin.orders.show', $order),
        ], $order->email);

        return redirect()->route('order.complete', $order->order_number);
    }

    public function complete(string $number)
    {
        abort_unless(session('last_order') === $number, 404);
        $order = Order::where('order_number', $number)->with('items')->firstOrFail();
        return view('site.order-complete', compact('order'));
    }

    public function track(Request $request)
    {
        $order = null;
        $searched = false;
        if ($request->filled('order') && $request->filled('phone')) {
            $searched = true;
            $order = Order::where('order_number', strtoupper(trim($request->get('order'))))
                ->where('phone', bd_phone($request->get('phone')) ?? '-')
                ->with(['items', 'histories'])->first();
        }
        return view('site.track', compact('order', 'searched'));
    }
}
