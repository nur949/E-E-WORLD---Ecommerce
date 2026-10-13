@extends('layouts.site')
@section('title', 'Checkout')
@section('body_class', 'page-checkout')

@php
    $insideFee = \App\Support\Cart::shippingFee('inside', $subtotal);
    $outsideFee = \App\Support\Cart::shippingFee('outside', $subtotal);
    $bkash = setting('bkash_enabled') === '1';
    $pm = old('payment_method', 'cod');
@endphp

@section('content')
<section class="section-sm">
    <div class="wrap">
        <nav class="crumbs dark" aria-label="Breadcrumb"><a href="{{ route('cart') }}">Bag</a><span>/</span><span>Checkout</span></nav>
        <h1 class="title-lg">Checkout</h1>

        @if ($errors->any())
            <div class="alert alert-err">
                @if ($errors->has('cart')){{ $errors->first('cart') }}@else Please check the highlighted fields. @endif
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.place') }}" class="cart-layout" style="margin-top:28px" x-data="checkout" x-on:submit="submitting"
              data-subtotal="{{ $subtotal }}" data-discount="{{ $discount + $bulk_discount }}" data-currency="{{ setting('currency_symbol', 'Tk') }}" novalidate>
            @csrf
            <div>
                @if ($customer)
                    <div class="signed-note">{!! icon('user') !!} <span>Signed in as <strong>{{ $customer->name }}</strong>. This order will be saved to your account.</span></div>
                @else
                    <div class="signed-note">{!! icon('user') !!} <span>Have an account? <a href="{{ route('account.login', ['next' => 'checkout']) }}"><u>Sign in</u></a> for faster checkout and order history.</span></div>
                @endif
                <div class="step-title"><b>1</b> Contact and delivery</div>
                <div class="form-grid">
                    <div class="field">
                        <label for="customer_name">Full name *</label>
                        <input class="input @error('customer_name') is-invalid @enderror" id="customer_name" name="customer_name" value="{{ old('customer_name', $customer?->name) }}" required autocomplete="name">
                        @error('customer_name')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="phone">Mobile number *</label>
                        <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" inputmode="numeric" placeholder="01XXXXXXXXX" value="{{ old('phone', $customer?->phone) }}" required autocomplete="tel">
                        @error('phone')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field full">
                        <label for="address">Full address *</label>
                        <textarea class="textarea @error('address') is-invalid @enderror" id="address" name="address" rows="2" placeholder="House, road, area" required autocomplete="street-address">{{ old('address', $customer?->address) }}</textarea>
                        @error('address')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="city">City / district</label>
                        <input class="input" id="city" name="city" value="{{ old('city', $customer?->city) }}" autocomplete="address-level2">
                    </div>
                    <div class="field">
                        <label for="email">Email (optional)</label>
                        <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $customer?->email) }}" autocomplete="email">
                        @error('email')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="step-title"><b>2</b> Delivery area</div>
                <label class="choice">
                    <input type="radio" name="area" value="inside" data-fee="{{ $insideFee }}" @checked(old('area', $area) === 'inside')>
                    <div><div class="t">Inside Dhaka</div><div class="d">Usually 1 to 2 working days</div></div>
                    <span class="r">{{ $insideFee > 0 ? money($insideFee) : 'Free' }}</span>
                </label>
                <label class="choice">
                    <input type="radio" name="area" value="outside" data-fee="{{ $outsideFee }}" @checked(old('area', $area) === 'outside')>
                    <div><div class="t">Outside Dhaka</div><div class="d">Usually 3 to 5 working days</div></div>
                    <span class="r">{{ $outsideFee > 0 ? money($outsideFee) : 'Free' }}</span>
                </label>

                <div class="step-title"><b>3</b> Payment</div>
                <label class="choice">
                    <input type="radio" name="payment_method" value="cod" @checked($pm === 'cod')>
                    <div><div class="t">Cash on delivery</div><div class="d">Pay in cash when your order arrives.</div></div>
                    {!! icon('cash') !!}
                </label>
                @if ($bkash)
                    <label class="choice">
                        <input type="radio" name="payment_method" value="bkash" @checked($pm === 'bkash')>
                        <div><div class="t">bKash</div><div class="d">Send money and enter your transaction ID.</div></div>
                        {!! icon('phone') !!}
                    </label>
                    <div class="choice-extra show" x-show="bkashOn" @if ($pm !== 'bkash') style="display:none" @endif>
                        <p class="muted" style="font-size:14px">{{ setting('bkash_instructions') }} @if ($n = setting('bkash_number'))<br><strong style="color:var(--text)">bKash number: {{ $n }}</strong>@endif</p>
                        <div class="field">
                            <label for="transaction_id">bKash transaction ID</label>
                            <input class="input @error('transaction_id') is-invalid @enderror" id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="For example 9A7B6C5D4E">
                            @error('transaction_id')<div class="error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endif

                <div class="field" style="margin-top:22px">
                    <label for="note">Order note (optional)</label>
                    <textarea class="textarea" id="note" name="note" rows="2" placeholder="Anything we should know about your order or delivery">{{ old('note') }}</textarea>
                </div>
            </div>

            <aside class="summary">
                <h3>Your order</h3>
                <div class="checkout-items">
                    @foreach ($lines as $line)
                        <div class="co-item">
                            <div class="ph"><img src="{{ media($line->product->image) }}" alt=""><span class="q">{{ $line->qty }}</span></div>
                            <div>
                                <div class="n">{{ $line->product->name }}</div>
                                <div class="o">{{ collect([$line->color, $line->size])->filter()->implode(' / ') }}</div>
                            </div>
                            <div>{{ money($line->total) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="sum-lines">
                    <div class="sum-row"><span>Subtotal</span><span>{{ money($subtotal) }}</span></div>
                    @if ($bulk_discount > 0)
                        <div class="sum-row"><span>Buy more, save {{ rtrim(rtrim(number_format($tier['current']['percent'], 2), '0'), '.') }}%</span><span>- {{ money($bulk_discount) }}</span></div>
                    @endif
                    @if ($coupon)
                        <div class="sum-row"><span>Discount ({{ $coupon->code }})</span><span>- {{ money($discount) }}</span></div>
                    @endif
                    <div class="sum-row"><span>Delivery</span><span x-text="ship">{{ $shipping > 0 ? money($shipping) : 'Free' }}</span></div>
                    <div class="sum-row total"><span>Total</span><span x-text="total">{{ money($total) }}</span></div>
                </div>
                @unless ($coupon)
                    <p class="muted" style="font-size:13px;margin:12px 0 0">Have a coupon? <a href="{{ route('cart') }}"><u>Apply it in your bag</u></a>.</p>
                @endunless
                <button type="submit" class="btn btn-block" style="margin-top:22px" x-bind:class="btnClass">Place order {!! icon('arrow-right', 'icon icon-end') !!}</button>
                @if ($note = setting('checkout_note'))<p class="muted" style="font-size:13px;margin:14px 0 0;text-align:center">{{ $note }}</p>@endif
                <div class="secure">{!! icon('lock') !!} Your details are safe with us.</div>
            </aside>
        </form>
    </div>
</section>
@endsection
