<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('site.cart', Cart::totals());
    }

    /** Slide-out cart drawer markup (loaded with fetch). */
    public function drawer()
    {
        return response()->json([
            'html' => view('site.partials.cart-drawer', Cart::totals())->render(),
            'count' => Cart::count(),
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'qty' => 'nullable|integer|min:1|max:20',
            'color' => 'nullable|string|max:60',
            'size' => 'nullable|string|max:30',
        ]);
        $product = Product::active()->findOrFail($data['product_id']);

        $error = null;
        $colors = collect($product->color_options)->pluck('name');
        $sizes = collect($product->sizes ?? []);
        $color = $data['color'] ?? null;
        $size = $data['size'] ?? null;
        if ($colors->isNotEmpty() && ! $colors->contains($color)) {
            $color = $colors->count() === 1 ? $colors->first() : null;
            $error = $color ? null : 'Please choose a colour.';
        }
        if (! $error && $sizes->isNotEmpty() && ! $sizes->contains($size)) {
            $size = $sizes->count() === 1 ? $sizes->first() : null;
            $error = $size ? null : 'Please choose a size.';
        }
        if (! $error && $product->stock <= 0) {
            $error = 'Sorry, this item is out of stock.';
        }

        if ($error) {
            return $request->expectsJson()
                ? response()->json(['message' => $error], 422)
                : back()->with('error', $error);
        }

        Cart::add($product, (int) ($data['qty'] ?? 1), $color, $size);

        if ($request->boolean('buy_now')) {
            return $request->expectsJson()
                ? response()->json(['redirect' => route('checkout')])
                : redirect()->route('checkout');
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Added to your bag.', 'count' => Cart::count()])
            : redirect()->route('cart')->with('success', 'Added to your bag.');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['key' => 'required|string|max:120', 'qty' => 'required|integer|min:0|max:20']);
        Cart::set($data['key'], (int) $data['qty']);
        return $request->expectsJson() ? response()->json(['count' => Cart::count()]) : back();
    }

    public function remove(Request $request)
    {
        $data = $request->validate(['key' => 'required|string|max:120']);
        Cart::remove($data['key']);
        return $request->expectsJson() ? response()->json(['count' => Cart::count()]) : back()->with('success', 'Item removed.');
    }

    public function coupon(Request $request)
    {
        if ($request->boolean('remove')) {
            session()->forget('coupon');
            return back()->with('success', 'Coupon removed.');
        }
        $data = $request->validate(['code' => 'required|string|max:40']);
        $coupon = Coupon::findCode($data['code']);
        $subtotal = (float) Cart::lines()->sum('total');
        $problem = $coupon ? $coupon->problem($subtotal) : 'This coupon code is not valid.';
        if ($problem) {
            return back()->with('coupon_error', $problem)->withInput();
        }
        session(['coupon' => $coupon->code]);
        return back()->with('success', 'Coupon '.$coupon->code.' applied.');
    }
}
