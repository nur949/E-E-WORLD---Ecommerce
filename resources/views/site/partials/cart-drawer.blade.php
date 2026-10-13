@php $free = (float) setting('free_shipping_min', 0); @endphp
<div class="drawer-body">
    @if ($lines->isNotEmpty() && ($tier['next'] || $tier['current']))
        <div class="tier-note">
            {!! icon('tag') !!}
            @if ($tier['next'])
                Add {{ $tier['next']['need'] }} more {{ \Illuminate\Support\Str::plural('cap', $tier['next']['need']) }} to save {{ rtrim(rtrim(number_format($tier['next']['percent'], 2), '0'), '.') }}%.
            @else
                You are saving {{ rtrim(rtrim(number_format($tier['current']['percent'], 2), '0'), '.') }}% for buying {{ $tier['current']['min'] }} or more.
            @endif
        </div>
    @endif
    @forelse ($lines as $line)
        <div class="mini-line" data-line="{{ $line->key }}" data-qty="{{ $line->qty }}">
            <a href="{{ route('product', $line->product->slug) }}">
                <img src="{{ media($line->product->image) }}" alt="{{ $line->product->name }}">
            </a>
            <div>
                <a href="{{ route('product', $line->product->slug) }}" class="name">{{ $line->product->name }}</a>
                <div class="opts">{{ collect([$line->color, $line->size])->filter()->implode(' / ') }}</div>
                <div class="qty" style="margin-top:10px;height:34px">
                    <button type="button" data-step="-1" aria-label="Decrease">{!! icon('minus') !!}</button>
                    <input type="number" value="{{ $line->qty }}" readonly aria-label="Quantity">
                    <button type="button" data-step="1" aria-label="Increase">{!! icon('plus') !!}</button>
                </div>
                <button type="button" class="remove" data-remove="{{ $line->key }}">Remove</button>
            </div>
            <div class="price">{{ money($line->total) }}</div>
        </div>
    @empty
        <div class="mini-empty">
            {!! icon('bag') !!}
            <p>Your bag is empty.</p>
            <a href="{{ route('shop') }}" class="btn btn-outline btn-sm">Start shopping</a>
        </div>
    @endforelse
</div>
@if ($lines->isNotEmpty())
    <div class="drawer-foot">
        @if ($free > 0)
            @php $net = $subtotal - $bulk_discount; @endphp
            <div class="free-bar">
                @if ($net >= $free)
                    You have unlocked free delivery.
                @else
                    Add {{ money($free - $net) }} more for free delivery.
                @endif
                <div class="track"><div class="fill" style="width: {{ min(100, round($net / $free * 100)) }}%"></div></div>
            </div>
        @endif
        <div class="sum-row"><span>Subtotal</span><span>{{ money($subtotal) }}</span></div>
        @if ($bulk_discount > 0)
            <div class="sum-row"><span>Buy more, save more</span><span>- {{ money($bulk_discount) }}</span></div>
        @endif
        <div class="sum-row total"><span>Total</span><strong>{{ money($subtotal - $bulk_discount) }}</strong></div>
        <p class="muted" style="font-size:13px;margin:4px 0 16px">Delivery and coupons are applied at checkout.</p>
        <a href="{{ route('checkout') }}" class="btn btn-block">Checkout {!! icon('arrow-right', 'icon icon-end') !!}</a>
        <a href="{{ route('cart') }}" class="btn btn-outline btn-block" style="margin-top:10px">View bag</a>
    </div>
@endif
