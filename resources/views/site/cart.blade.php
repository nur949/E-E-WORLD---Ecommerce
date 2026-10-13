@extends('layouts.site')
@section('title', 'Your Bag')
@section('body_class', 'page-cart')

@section('content')
<section class="section-sm">
    <div class="wrap">
        <nav class="crumbs dark" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Bag</span></nav>
        <h1 class="title-lg">Your Bag</h1>

        @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-err">{{ session('error') }}</div>@endif

        @if ($lines->isEmpty())
            <div class="empty-state">
                {!! icon('bag') !!}
                <h3>Your bag is empty</h3>
                <p>Discover caps made to international standards.</p>
                <a href="{{ route('shop') }}" class="btn">Start shopping {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        @else
            <div class="cart-layout" style="margin-top:28px">
                <div>
                    <table class="cart-table">
                        <thead><tr><th>Product</th><th class="c-price">Price</th><th>Quantity</th><th style="text-align:right">Total</th></tr></thead>
                        <tbody>
                        @foreach ($lines as $line)
                            <tr>
                                <td class="c-prod">
                                    <div class="cart-prod">
                                        <a href="{{ route('product', $line->product->slug) }}"><img src="{{ media($line->product->image) }}" alt="{{ $line->product->name }}"></a>
                                        <div>
                                            <a href="{{ route('product', $line->product->slug) }}" class="name">{{ $line->product->name }}</a>
                                            <div class="opts">{{ collect([$line->color, $line->size])->filter()->implode(' / ') }}</div>
                                            @unless ($line->enough_stock)
                                                <div class="warn">Only {{ max($line->product->stock, 0) }} left. Please reduce the quantity.</div>
                                            @endunless
                                            <form method="POST" action="{{ route('cart.remove') }}" style="margin-top:6px">
                                                @csrf
                                                <input type="hidden" name="key" value="{{ $line->key }}">
                                                <button class="remove" style="border:0;background:none;padding:0;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);text-decoration:underline;text-underline-offset:3px">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                                <td class="c-price">{{ money($line->price) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('cart.update') }}">
                                        @csrf
                                        <input type="hidden" name="key" value="{{ $line->key }}">
                                        <div class="qty">
                                            <button type="button" data-qty="-1" aria-label="Decrease">{!! icon('minus') !!}</button>
                                            <input type="number" name="qty" value="{{ $line->qty }}" min="0" max="20" data-autosubmit aria-label="Quantity">
                                            <button type="button" data-qty="1" aria-label="Increase">{!! icon('plus') !!}</button>
                                        </div>
                                    </form>
                                </td>
                                <td style="text-align:right;font-weight:500">{{ money($line->total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <a href="{{ route('shop') }}" class="link-arrow" style="margin-top:28px">{!! icon('arrow-left') !!} Continue shopping</a>
                </div>

                <aside class="summary">
                    <h3>Order summary</h3>
                    <div class="sum-lines">
                        <div class="sum-row"><span>Subtotal ({{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }})</span><span>{{ money($subtotal) }}</span></div>
                        @if ($bulk_discount > 0)
                            <div class="sum-row"><span>Buy more, save {{ rtrim(rtrim(number_format($tier['current']['percent'], 2), '0'), '.') }}%</span><span>- {{ money($bulk_discount) }}</span></div>
                        @endif
                        @if ($coupon)
                            <div class="sum-row"><span>Discount ({{ $coupon->code }})</span><span>- {{ money($discount) }}</span></div>
                        @endif
                        <div class="sum-row"><span>Delivery</span><span class="muted">From {{ money(min((float) setting('shipping_inside_dhaka', 70), (float) setting('shipping_outside_dhaka', 130))) }}</span></div>
                        <div class="sum-row total"><span>Estimated total</span><span>{{ money($subtotal - $bulk_discount - $discount) }}</span></div>
                    </div>

                    @if ($coupon)
                        <form method="POST" action="{{ route('cart.coupon') }}" class="coupon-form">
                            @csrf
                            <input type="hidden" name="remove" value="1">
                            <span class="muted" style="flex:1;align-self:center">Coupon <strong>{{ $coupon->code }}</strong> applied</span>
                            <button class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('cart.coupon') }}" class="coupon-form">
                            @csrf
                            <input class="input" name="code" placeholder="Coupon code" value="{{ old('code') }}" aria-label="Coupon code">
                            <button class="btn btn-outline">Apply</button>
                        </form>
                        @if (session('coupon_error') || $coupon_error)
                            <div class="error" style="margin:-8px 0 14px">{{ session('coupon_error') ?: $coupon_error }}</div>
                        @endif
                    @endif

                    <a href="{{ route('checkout') }}" class="btn btn-block">Proceed to checkout {!! icon('arrow-right', 'icon icon-end') !!}</a>
                    <div class="secure">{!! icon('lock') !!} Secure checkout. Cash on delivery available.</div>
                </aside>
            </div>
        @endif
    </div>
</section>
@endsection
