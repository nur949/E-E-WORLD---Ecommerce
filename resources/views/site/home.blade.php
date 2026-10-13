@extends('layouts.site')
@section('body_class', 'page-home')

@php
    $flashEnds = setting('flash_sale_ends_at');
    $flashOn = setting('flash_sale_show') === '1' && setting('flash_sale_title')
        && (! $flashEnds || \Illuminate\Support\Carbon::parse($flashEnds, 'Asia/Dhaka')->isFuture());
    $marquee = collect(explode('|', (string) setting('marquee_text')))->map(fn ($t) => trim($t))->filter();
@endphp

@section('content')

{{-- Hero slider --}}
@if ($sliders->isNotEmpty())
    <section class="hero on-dark" x-data="heroSlider" aria-roledescription="carousel" aria-label="Featured">
        @foreach ($sliders as $slide)
            <div class="hero-slide {{ $loop->first ? 'is-active' : '' }}" aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                <div class="hero-media">
                    @if ($slide->image)
                        <picture>
                            @if ($slide->mobile_image)<source media="(max-width: 640px)" srcset="{{ media($slide->mobile_image) }}">@endif
                            <img src="{{ media($slide->image) }}" alt="" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        </picture>
                    @endif
                </div>
                <div class="wrap">
                    <div class="hero-content">
                        @if ($slide->eyebrow)<span class="eyebrow">{{ $slide->eyebrow }}</span>@endif
                        @if ($loop->first)
                            <h1 class="title-xl">{{ strtoupper($slide->title) }}</h1>
                        @else
                            <h2 class="title-xl">{{ strtoupper($slide->title) }}</h2>
                        @endif
                        <hr class="rule">
                        @if ($slide->tagline)<div class="hero-tagline">{{ $slide->tagline }}</div>@endif
                        @if ($slide->text)<p class="hero-text">{{ $slide->text }}</p>@endif
                        @if ($slide->button_text)
                            <a href="{{ $slide->button_url ?: route('shop') }}" class="btn btn-ghost-light">{{ $slide->button_text }} {!! icon('arrow-right', 'icon icon-end') !!}</a>
                        @endif
                    </div>
                </div>
                @if ($slide->script_text)
                    <div class="hero-script script" aria-hidden="true">{{ $slide->script_text }}</div>
                @endif
            </div>
        @endforeach
    </section>
@endif

{{-- Flash sale strip with live countdown --}}
@if ($flashOn)
    <section class="flash" x-data="countdown" x-show="running" data-end="{{ $flashEnds ? \Illuminate\Support\Carbon::parse($flashEnds, 'Asia/Dhaka')->toIso8601String() : '' }}">
        <div class="wrap flash-inner">
            <span class="flash-label">{!! icon('zap') !!} {{ setting('flash_sale_label', 'Flash sale') }}</span>
            <strong class="flash-title">{{ setting('flash_sale_title') }}</strong>
            @if ($flashEnds)
                <div class="flash-timer" aria-label="Time left">
                    <span><b x-text="days">00</b><i>days</i></span>
                    <span><b x-text="hours">00</b><i>hrs</i></span>
                    <span><b x-text="minutes">00</b><i>min</i></span>
                    <span><b x-text="seconds">00</b><i>sec</i></span>
                </div>
            @endif
            <a href="{{ setting('flash_sale_url', route('shop', ['sale' => 1])) }}" class="btn btn-light btn-sm">{{ setting('flash_sale_button', 'Shop now') }}</a>
        </div>
    </section>
@endif

{{-- Collections carousel --}}
@if (section_on('home_collections_show') && $collections->isNotEmpty())
    <section class="collections" aria-label="Collections">
        <div class="wrap">
            <div class="slider" x-data="slider" data-autoplay="5000" style="--per: 6; --per-md: 4; --per-sm: 2.3; --gap: 14px">
                <div class="slider-track" data-track>
                    @foreach ($collections as $c)
                        <a href="{{ route('collection', $c->slug) }}" class="slide collection-card">
                            @if ($c->image)<img src="{{ media($c->image) }}" alt="{{ $c->name }} collection" loading="lazy" draggable="false">@endif
                            <span class="label">
                                <strong>{{ $c->name }}</strong>
                                <span>View collection {!! icon('arrow-right') !!}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
                <button type="button" class="slider-arrow prev" x-on:click="prev" aria-label="Previous collections">{!! icon('chevron-left') !!}</button>
                <button type="button" class="slider-arrow next" x-on:click="next" aria-label="Next collections">{!! icon('chevron-right') !!}</button>
            </div>
        </div>
    </section>
@endif

{{-- Promises, said plainly --}}
@if (section_on('home_features_show'))
    <div class="wrap">
        <ul class="promise-line">
            @for ($n = 1; $n <= 4; $n++)
                @if (setting("feature_{$n}_title"))
                    <li><strong>{{ setting("feature_{$n}_title") }}</strong> {{ setting("feature_{$n}_text") }}</li>
                @endif
            @endfor
        </ul>
    </div>
@endif

{{-- Trending tabs (AJAX) --}}
@if (section_on('home_tabs_show') && count($tabs))
    <section class="section" x-data="productTabs">
        <div class="wrap">
            <div class="h-head">
                <h2 class="h-title">{{ setting('home_tabs_title', 'Trending now') }}</h2>
                <a href="{{ $tabs[$firstTab]['url'] }}" x-bind:href="viewAll" class="h-link">See everything</a>
            </div>
            <div class="tabs" role="tablist">
                @foreach ($tabs as $key => $tab)
                    <button type="button" role="tab" class="{{ $key === $firstTab ? 'active' : '' }}" aria-selected="{{ $key === $firstTab ? 'true' : 'false' }}"
                            data-tab="{{ $key }}" data-src="{{ route('products.tab', $key) }}" data-url="{{ $tab['url'] }}" x-on:click="pick">
                        {{ $tab['label'] }} <sup>{{ $tab['count'] }}</sup>
                    </button>
                @endforeach
            </div>
            <div class="slider card-slider" x-data="slider" style="--per: 4; --per-md: 3; --per-sm: 1.7; --gap: 18px">
                <div class="slider-track product-track" data-track data-tab-grid x-bind:class="gridClass">
                    @include('site.partials.product-grid', ['products' => $firstTabProducts])
                </div>
                <button type="button" class="slider-arrow prev" x-on:click="prev" aria-label="Previous products">{!! icon('chevron-left') !!}</button>
                <button type="button" class="slider-arrow next" x-on:click="next" aria-label="Next products">{!! icon('chevron-right') !!}</button>
            </div>
        </div>
    </section>
@endif

{{-- Our story, as a note from the team --}}
@if (section_on('home_story_show'))
    <section class="section-sm">
        <div class="wrap">
            <div class="note">
                <div class="note-media">
                    @if ($img = setting('home_story_image'))<img src="{{ media($img) }}" alt="Embroidering a cap in our workshop" loading="lazy">@endif
                </div>
                <div class="note-body">
                    <h2 class="h-title">Why we started {{ setting('site_name', 'E&E World') }}</h2>
                    @foreach (preg_split('/\r\n|\r|\n/', (string) setting('home_story_text')) as $para)
                        @if (trim($para) !== '')<p>{{ $para }}</p>@endif
                    @endforeach
                    <p class="note-sign">The {{ setting('site_name', 'E&E World') }} team, Dhaka</p>
                    <a href="{{ route('page', 'our-story') }}" class="h-link">Read the full story</a>
                </div>
            </div>
        </div>
    </section>
@endif

@include('site.partials.home-limited')

{{-- Signature edit (carousel) --}}
@if (section_on('home_featured_show') && $featured->isNotEmpty())
    <section class="section">
        <div class="wrap slider" x-data="slider" style="--per: 4; --per-md: 3; --per-sm: 1.7; --gap: 18px">
            <div class="h-head">
                <div>
                    <h2 class="h-title">{{ setting('home_featured_title', 'The Signature Edit') }}</h2>
                    <p class="h-sub">The caps we reach for ourselves.</p>
                </div>
                <div class="h-actions">
                    <a href="{{ route('shop') }}" class="h-link">Shop all</a>
                    <span class="edition-arrows">
                        <button type="button" x-on:click="prev" aria-label="Previous">&larr;</button>
                        <button type="button" x-on:click="next" aria-label="Next">&rarr;</button>
                    </span>
                </div>
            </div>
            <div class="slider-track product-track" data-track>
                @foreach ($featured as $product)
                    <div class="slide">@include('site.partials.product-card')</div>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- How they are made --}}
@if (section_on('home_quality_show') && setting('home_quality_title'))
    <section class="section-sm">
        <div class="wrap">
            <div class="craft-split">
                <div class="craft-copy">
                    <h2 class="h-title">{{ setting('home_quality_title') }}</h2>
                    <p>{{ setting('home_quality_text') }}</p>
                    <ol class="craft-facts">
                        <li><span>01</span>Cotton twill and wool blends, chosen for colour that lasts.</li>
                        <li><span>02</span>Reinforced stitching on every panel.</li>
                        <li><span>03</span>Every cap checked by hand before it is packed.</li>
                    </ol>
                    <a href="{{ route('page', 'quality') }}" class="h-link">How we make them</a>
                </div>
                <div class="craft-photo">
                    @if ($img = setting('home_quality_image'))<img src="{{ media($img) }}" alt="" loading="lazy">@endif
                </div>
            </div>
        </div>
    </section>
@endif

{{-- Reviews --}}
@if (section_on('home_reviews_show') && $testimonials->isNotEmpty())
    <section class="section">
        <div class="wrap slider" x-data="slider" style="--per: 3; --per-md: 2; --per-sm: 1.1; --gap: 40px">
            <div class="h-head">
                <h2 class="h-title">What customers tell us</h2>
                @if ($testimonials->count() > 3)
                    <span class="edition-arrows">
                        <button type="button" x-on:click="prev" aria-label="Previous">&larr;</button>
                        <button type="button" x-on:click="next" aria-label="Next">&rarr;</button>
                    </span>
                @endif
            </div>
            <div class="slider-track" data-track>
                @foreach ($testimonials as $t)
                    <figure class="slide quote">
                        <blockquote>&ldquo;{{ $t->quote }}&rdquo;</blockquote>
                        <figcaption>{{ $t->name }}@if ($t->location), {{ $t->location }}@endif <span class="quote-stars" aria-label="{{ $t->rating }} out of 5">{{ str_repeat('★', $t->rating) }}</span></figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Store locations --}}
@if (section_on('home_stores_show') && $stores->isNotEmpty())
    <section class="section">
        <div class="wrap">
            <div class="h-head"><h2 class="h-title">{{ setting('home_stores_title', 'Visit our stores') }}</h2></div>
            @include('site.partials.store-grid', ['stores' => $stores])
        </div>
    </section>
@endif

{{-- Newsletter --}}
@if (section_on('home_newsletter_show'))
    <section class="section-sm">
        <div class="wrap">
            <div class="letter">
                <div>
                    <h2 class="h-title">{{ setting('newsletter_title', 'Join the list') }}</h2>
                    <p>{{ setting('newsletter_text') }}</p>
                </div>
                <form class="newsletter-form" method="POST" action="{{ route('newsletter') }}" x-data="ajaxForm" x-on:submit.prevent="submit" data-toast="1">
                    @csrf
                    <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
                    <button type="submit" x-bind:class="btnClass">Subscribe</button>
                </form>
            </div>
        </div>
    </section>
@endif

{{-- Recently viewed --}}
<section class="section-sm" x-data="productList" data-source="recent" data-limit="8" x-show="showList">
    <div class="wrap">
        <div class="h-head"><h2 class="h-title">You looked at these</h2></div>
        <div class="slider card-slider" x-data="slider" style="--per: 5; --per-md: 3; --per-sm: 1.7; --gap: 16px">
            <div class="slider-track product-track" data-track data-list-grid></div>
            <button type="button" class="slider-arrow prev" x-on:click="prev" aria-label="Previous">{!! icon('chevron-left') !!}</button>
            <button type="button" class="slider-arrow next" x-on:click="next" aria-label="Next">{!! icon('chevron-right') !!}</button>
        </div>
    </div>
</section>
@endsection
