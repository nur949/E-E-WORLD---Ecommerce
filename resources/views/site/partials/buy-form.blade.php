{{-- Shared option picker and add-to-bag form (product page and quick view). --}}
@php
    $colors = $product->color_options;
    $sizes = $product->sizes ?? [];
    $low = (int) setting('low_stock_threshold', 5);
    $prefix = $prefix ?? 'p';
@endphp
<form data-add-to-cart method="POST" action="{{ route('cart.add') }}">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">

    @if ($colors)
        <div class="opt-group">
            <div class="opt-head">Colour <span x-text="color">{{ $colors[0]['name'] }}</span></div>
            <div class="color-opts">
                @foreach ($colors as $c)
                    <input type="radio" name="color" id="{{ $prefix }}c{{ $loop->index }}" value="{{ $c['name'] }}" @checked($loop->first)>
                    <label for="{{ $prefix }}c{{ $loop->index }}" style="background: {{ $c['hex'] }}" title="{{ $c['name'] }}"><span class="sr-only">{{ $c['name'] }}</span></label>
                @endforeach
            </div>
        </div>
    @endif

    @if ($sizes)
        <div class="opt-group">
            <div class="opt-head">
                <span class="opt-label">Size <span x-text="size">{{ $sizes[0] }}</span></span>
                @if (setting('size_guide'))<button type="button" class="link-btn" data-size-guide>{!! icon('ruler-tape') !!} Size guide</button>@endif
            </div>
            <div class="size-opts">
                @foreach ($sizes as $s)
                    <input type="radio" name="size" id="{{ $prefix }}s{{ $loop->index }}" value="{{ $s }}" @checked($loop->first)>
                    <label for="{{ $prefix }}s{{ $loop->index }}">{{ $s }}</label>
                @endforeach
            </div>
        </div>
    @endif

    @if ($product->in_stock)
        <div class="buy-row" data-buy-anchor>
            <div class="qty qty-lg">
                <button type="button" x-on:click="dec" aria-label="Decrease quantity">{!! icon('minus') !!}</button>
                <input type="number" name="qty" value="1" min="1" max="{{ min($product->stock, 20) }}" x-bind:value="qty" x-on:change="setQty" aria-label="Quantity">
                <button type="button" x-on:click="inc" aria-label="Increase quantity">{!! icon('plus') !!}</button>
            </div>
            <button type="submit" class="btn btn-outline">{!! icon('bag') !!} Add to bag</button>
        </div>
        <button type="submit" name="buy_now" value="1" class="btn btn-block">Buy it now {!! icon('arrow-right', 'icon icon-end') !!}</button>
    @endif
</form>

<div class="stock-note {{ ! $product->in_stock ? 'out' : ($product->stock <= $low ? 'low' : '') }}">
    <i></i>
    @if (! $product->in_stock)
        Sold out for now
    @elseif ($product->stock <= $low)
        Hurry, only {{ $product->stock }} left
    @else
        In stock, ready to ship
    @endif
</div>

@unless ($product->in_stock)
    <form class="notify-form" method="POST" action="{{ route('product.notify', $product->slug) }}" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass">
        @csrf
        <p class="notify-title">{!! icon('clock') !!} Get notified when it is back</p>
        <div class="inline-form">
            <input class="input" name="contact" placeholder="Mobile number or email" required aria-label="Mobile number or email">
            <button class="btn" x-bind:class="btnClass">Notify me</button>
        </div>
        <div class="error" data-error-for="contact"></div>
        <p class="form-ok" x-show="hasMessage" x-text="message"></p>
    </form>
@endunless
