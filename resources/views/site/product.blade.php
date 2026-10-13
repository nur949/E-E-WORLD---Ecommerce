@extends('layouts.site')
@section('title', $product->meta_title ?: $product->name)
@section('description', $product->meta_description ?: $product->short_description)
@section('og_image', media($product->image))
@section('og_type', 'product')
@section('body_class', 'page-product')

@php
    $images = $product->all_images;
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => array_map('media', $images),
        'description' => strip_tags((string) ($product->short_description ?: $product->description)),
        'sku' => $product->sku,
        'brand' => ['@type' => 'Brand', 'name' => setting('site_name', 'E&E World')],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'BDT',
            'price' => number_format($product->final_price, 2, '.', ''),
            'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => route('product', $product->slug),
        ],
    ];
    if ($product->reviews_count > 0) {
        $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $product->rating_avg, 'reviewCount' => $product->reviews_count];
    }
@endphp

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div x-data="trackView" data-id="{{ $product->id }}"></div>
<section class="section-sm" x-data="productForm" data-max="{{ min($product->stock, 20) }}" data-sticky="1">
    <div class="wrap">
        <nav class="crumbs dark" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><span>/</span>
            <a href="{{ route('shop') }}">Shop</a><span>/</span>
            @if ($product->category)<a href="{{ route('collection', $product->category->slug) }}">{{ $product->category->name }}</a><span>/</span>@endif
            <span>{{ $product->name }}</span>
        </nav>

        <div class="pdp">
            <div class="gallery {{ count($images) > 1 ? '' : 'single' }}" x-data="gallery">
                @if (count($images) > 1)
                    <div class="gallery-thumbs">
                        @foreach ($images as $img)
                            <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-thumb data-src="{{ media($img) }}" x-on:click="pick" aria-label="View image {{ $loop->iteration }}">
                                <img src="{{ media($img) }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="gallery-main" x-bind:class="mainClass" x-on:click="toggleZoom" x-on:mousemove="move">
                    @if ($images)
                        <img src="{{ media($images[0]) }}" alt="{{ $product->name }}" data-main-img>
                    @endif
                    <span class="pc-badges">
                        @if ($product->on_sale && $product->in_stock)<span class="badge badge-sale">-{{ $product->discount_percent }}%</span>@endif
                        @if ($product->is_limited)<span class="badge badge-dark">Limited edition</span>@elseif ($product->is_new)<span class="badge">New</span>@endif
                    </span>
                </div>
            </div>

            <div class="pdp-info">
                @if ($product->category)<span class="eyebrow">{{ $product->category->name }}</span>@endif
                <h1>{{ $product->name }}</h1>
                @if ($product->reviews_count > 0)
                    <a href="#reviews" class="qv-rating">@include('site.partials.stars', ['rating' => $product->rating_avg]) <span>{{ number_format($product->rating_avg, 1) }} ({{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }})</span></a>
                @endif
                <div class="pdp-price price">
                    <span class="now {{ $product->on_sale ? 'sale' : '' }}">{{ money($product->final_price) }}</span>
                    @if ($product->on_sale)
                        <del>{{ money($product->price) }}</del>
                        <span class="save">Save {{ money($product->price - $product->final_price) }}</span>
                    @endif
                </div>
                @if ($product->short_description)<p class="pdp-short">{{ $product->short_description }}</p>@endif

                @php $tiers = \App\Support\Cart::tiers(); @endphp
                @if ($tiers)
                    <div class="tier-box">
                        <strong>{!! icon('tag') !!} Buy more, save more</strong>
                        <div class="tier-list">
                            @foreach ($tiers as $min => $pct)
                                <span>Buy {{ $min }}{{ $loop->last ? '+' : '' }}, save {{ rtrim(rtrim(number_format($pct, 2), '0'), '.') }}%</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @include('site.partials.buy-form', ['prefix' => 'p'])

                <button type="button" class="link-btn wish-line" data-wish="{{ $product->id }}">{!! icon('heart', 'icon i-off') !!}{!! icon('heart-fill', 'icon i-on') !!} <span>Save to wishlist</span></button>

                <div class="perks">
                    <div>{!! icon('truck') !!} {{ setting('delivery_time', 'Fast delivery across Bangladesh') }}</div>
                    <div>{!! icon('cash') !!} Cash on delivery{{ setting('bkash_enabled') === '1' ? ', or pay with bKash' : '' }}</div>
                    <div>{!! icon('refresh') !!} Easy exchange within 3 days. <a href="{{ route('returns') }}"><u>Request here</u></a></div>
                </div>

                @if ($product->description)
                    <details class="acc" open>
                        <summary>Description {!! icon('chevron-down') !!}</summary>
                        <div class="acc-body prose" style="font-size:16px">{!! $product->description !!}</div>
                    </details>
                @endif
                @if ($product->features)
                    <details class="acc">
                        <summary>Highlights {!! icon('chevron-down') !!}</summary>
                        <div class="acc-body"><ul>@foreach ($product->features as $f)<li>{{ $f }}</li>@endforeach</ul></div>
                    </details>
                @endif
                @if ($product->specifications)
                    <details class="acc">
                        <summary>Specifications {!! icon('chevron-down') !!}</summary>
                        <div class="acc-body">
                            <table class="spec-table">
                                @if ($product->sku)<tr><th>SKU</th><td>{{ $product->sku }}</td></tr>@endif
                                @foreach ($product->specifications as $s)
                                    <tr><th>{{ $s['label'] }}</th><td>{{ $s['value'] }}</td></tr>
                                @endforeach
                            </table>
                        </div>
                    </details>
                @endif
                <details class="acc">
                    <summary>Delivery and exchange {!! icon('chevron-down') !!}</summary>
                    <div class="acc-body">
                        <p>Inside Dhaka delivery {{ money(setting('shipping_inside_dhaka', 70)) }}, outside Dhaka {{ money(setting('shipping_outside_dhaka', 130)) }}.
                            @if ((float) setting('free_shipping_min', 0) > 0) Free delivery on orders over {{ money(setting('free_shipping_min')) }}. @endif</p>
                        <p style="margin:0">Read our <a href="{{ route('page', 'shipping-policy') }}"><u>shipping</u></a> and <a href="{{ route('page', 'return-policy') }}"><u>exchange</u></a> policies.</p>
                    </div>
                </details>
            </div>
        </div>
    </div>

    {{-- Sticky add-to-bag bar --}}
    @if ($product->in_stock)
        <div class="sticky-buy" x-bind:class="stickyClass">
            <div class="wrap sticky-inner">
                <img src="{{ media($product->image) }}" alt="">
                <div class="sb-text"><strong>{{ $product->name }}</strong><span>{{ money($product->final_price) }}</span></div>
                <button type="button" class="btn" data-sticky-btn x-on:click="stickyAdd">Add to bag</button>
            </div>
        </div>
    @endif
</section>

{{-- Reviews --}}
<section class="section bg-mist" id="reviews">
    <div class="wrap reviews-layout">
        <div>
            <span class="eyebrow">Customer reviews</span>
            <h2 class="title-md">What wearers say</h2>
            @if ($product->reviews_count > 0)
                <div class="rating-big">
                    <b>{{ number_format($product->rating_avg, 1) }}</b>
                    <div>@include('site.partials.stars', ['rating' => $product->rating_avg])<span class="muted">{{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }}</span></div>
                </div>
                <div class="rating-bars">
                    @for ($s = 5; $s >= 1; $s--)
                        @php $c = (int) ($breakdown[$s] ?? 0); @endphp
                        <div><span>{{ $s }}</span><i><em style="width: {{ $product->reviews_count ? round($c / $product->reviews_count * 100) : 0 }}%"></em></i><span>{{ $c }}</span></div>
                    @endfor
                </div>
            @else
                <p class="muted">No reviews yet. Be the first to share how it fits.</p>
            @endif

            <form class="review-form" method="POST" action="{{ route('product.review', $product->slug) }}" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass">
                @csrf
                <h4>Write a review</h4>
                <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="star-pick" x-data="starPicker">
                    <input type="hidden" name="rating" value="5">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" data-star="{{ $i }}" x-on:click="pick" aria-label="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">{!! icon('star') !!}</button>
                    @endfor
                </div>
                <div class="form-grid">
                    <div class="field"><input class="input" name="name" placeholder="Your name" required aria-label="Your name"><div class="error" data-error-for="name"></div></div>
                    <div class="field"><input class="input" name="phone" placeholder="Mobile (not shown)" aria-label="Mobile"></div>
                    <div class="field full"><textarea class="textarea" name="comment" rows="3" placeholder="How does it fit and feel?" required aria-label="Review"></textarea><div class="error" data-error-for="comment"></div></div>
                </div>
                <button class="btn" x-bind:class="btnClass">Submit review</button>
                <p class="form-ok" x-show="hasMessage" x-text="message"></p>
            </form>
        </div>
        <div class="review-list">
            @forelse ($reviews as $r)
                <article class="rv">
                    <div class="rv-head">
                        <span class="av">{{ strtoupper(mb_substr($r->name, 0, 1)) }}</span>
                        <div><strong>{{ $r->name }}</strong><div class="muted">{{ dhaka_time($r->created_at, 'd M Y') }}</div></div>
                        @include('site.partials.stars', ['rating' => $r->rating])
                    </div>
                    <p>{{ $r->comment }}</p>
                </article>
            @empty
                <div class="empty-state" style="padding:40px 0">{!! icon('star') !!}<p>Reviews from verified buyers will appear here.</p></div>
            @endforelse
        </div>
    </div>
</section>

@if ($related->isNotEmpty())
    <section class="section">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Complete the look</span>
                    <h2 class="title-md">You may also like</h2>
                </div>
                @if ($product->category)
                    <a href="{{ route('collection', $product->category->slug) }}" class="link-arrow">More {{ $product->category->name }} {!! icon('arrow-right') !!}</a>
                @endif
            </div>
            <div class="product-grid">
                @include('site.partials.product-grid', ['products' => $related])
            </div>
        </div>
    </section>
@endif

<section class="section-sm" x-data="productList" data-source="recent" data-limit="4" data-exclude="{{ $product->id }}" x-show="showList">
    <div class="wrap">
        <div class="section-head"><h2 class="title-md" style="margin:0">Recently viewed</h2></div>
        <div class="product-grid" data-list-grid></div>
    </div>
</section>
@endsection
