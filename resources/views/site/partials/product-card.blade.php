@php
    /** @var \App\Models\Product $product */
    $colors = $product->color_options;
@endphp
<article class="product-card reveal" data-id="{{ $product->id }}">
    <div class="pc-top">
        <a href="{{ route('product', $product->slug) }}" class="pc-media" aria-label="{{ $product->name }}">
            @if ($product->image)
                <img src="{{ media($product->image) }}" alt="{{ $product->name }}" class="main" loading="lazy">
            @endif
            @if ($product->hover_image)
                <img src="{{ media($product->hover_image) }}" alt="" class="alt" loading="lazy">
            @endif
        </a>
        <span class="pc-badges">
            @if (! $product->in_stock)
                <span class="badge badge-muted">Sold out</span>
            @elseif ($product->on_sale)
                <span class="badge badge-sale">-{{ $product->discount_percent }}%</span>
            @endif
            @if ($product->is_limited)
                <span class="badge badge-dark">Limited</span>
            @elseif ($product->is_new && $product->in_stock)
                <span class="badge">New</span>
            @endif
        </span>
        <button type="button" class="pc-wish" data-wish="{{ $product->id }}" aria-label="Save {{ $product->name }} to wishlist" aria-pressed="false">
            {!! icon('heart', 'icon i-off') !!}{!! icon('heart-fill', 'icon i-on') !!}
        </button>
        <button type="button" class="pc-plus" data-quick="{{ route('product.quick', $product->slug) }}" aria-label="Quick view {{ $product->name }}">
            {!! icon('plus') !!}
        </button>
    </div>
    <div class="pc-body">
        <div class="pc-meta">
            @if ($product->category)<span class="pc-cat">{{ $product->category->name }}</span>@endif
            @if ($product->reviews_count > 0)
                <span class="pc-rating">{!! icon('star') !!} {{ number_format($product->rating_avg, 1) }} <span>({{ $product->reviews_count }})</span></span>
            @endif
        </div>
        <a href="{{ route('product', $product->slug) }}" class="pc-name">{{ $product->name }}</a>
        <div class="price">
            <span class="now {{ $product->on_sale ? 'sale' : '' }}">{{ money($product->final_price) }}</span>
            @if ($product->on_sale)<del>{{ money($product->price) }}</del>@endif
        </div>
        @if (count($colors) > 1)
            <div class="swatches" aria-label="{{ count($colors) }} colours">
                @foreach (array_slice($colors, 0, 5) as $c)
                    <i style="background: {{ $c['hex'] }}" title="{{ $c['name'] }}"></i>
                @endforeach
            </div>
        @endif
    </div>
</article>
