<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = setting('site_name', 'E&E World');
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle ? $pageTitle.' | '.$siteName : setting('meta_title', $siteName);
        $metaDesc = trim($__env->yieldContent('description')) ?: setting('meta_description');
        $ogImage = trim($__env->yieldContent('og_image')) ?: media(setting('og_image'));
    @endphp
    <title>{{ $fullTitle }}</title>
    @if ($metaDesc)<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 160) }}">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    @if ($metaDesc)<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 200) }}">@endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0f141b">
    @if (logo_url())
        <link rel="icon" type="image/png" href="{{ logo_url() }}">
        <link rel="apple-touch-icon" href="{{ logo_url() }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Kristi&family=Libre+Caslon+Text:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
    @stack('head')
    @if ($ga = setting('ga_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script nonce="{{ $cspNonce ?? '' }}">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($ga));</script>
    @endif
    @if ($px = setting('fb_pixel_id'))
        <script nonce="{{ $cspNonce ?? '' }}">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json($px));fbq('track','PageView');</script>
    @endif
</head>
<body class="@yield('body_class')" x-data="shell" x-on:keydown.escape.window="closeAll">
<a href="#main" class="sr-only">Skip to content</a>

@if ($announce = setting('announcement'))
    <div class="announce" x-data="announce" x-show="visible" data-hash="{{ substr(md5($announce), 0, 8) }}">
        <div class="wrap announce-inner">
            <span>{{ $announce }}@if ($lt = setting('announcement_link_text')) <a href="{{ setting('announcement_link_url', route('shop')) }}">{{ $lt }} {!! icon('chevron-right') !!}</a>@endif</span>
            <button type="button" class="announce-x" x-on:click="dismiss" aria-label="Dismiss announcement">{!! icon('x') !!}</button>
        </div>
    </div>
@endif

<header class="site-header" x-bind:class="headerClass">
    <div class="wrap header-inner">
        <button class="icon-btn nav-toggle" type="button" x-on:click="openNav" aria-label="Open menu">{!! icon('menu') !!}</button>

        <a href="{{ route('home') }}" class="brand" aria-label="{{ $siteName }} home">
            @if ($light = media(setting('logo_light')))
                <img src="{{ $light }}" alt="" width="37" height="44">
            @endif
            <span class="brand-word">{{ strtoupper($siteName) }}</span>
        </a>

        <nav class="main-nav" aria-label="Main">
            <a href="{{ route('shop', ['sort' => 'newest']) }}" class="{{ request('sort') === 'newest' ? 'active' : '' }}">New in</a>
            <div class="has-mega">
                <a href="{{ route('shop') }}" class="{{ request()->routeIs('shop', 'collection', 'product') && request('sort') !== 'newest' && ! request('sale') ? 'active' : '' }}">Shop</a>
                <div class="mega">
                    <div class="wrap mega-inner">
                        <div class="mega-col">
                            <p class="mega-title">Shop by collection</p>
                            <ul class="mega-list">
                                @foreach ($navCollections as $c)
                                    <li><a href="{{ route('collection', $c->slug) }}"><span>{{ $c->name }}</span><em>{{ $c->products_count }}</em></a></li>
                                @endforeach
                            </ul>
                            <a href="{{ route('shop') }}" class="mega-all">All caps {!! icon('arrow-right') !!}</a>
                        </div>
                        <div class="mega-col">
                            <p class="mega-title">Discover</p>
                            <ul class="mega-list plain">
                                <li><a href="{{ route('shop', ['sort' => 'newest']) }}">New arrivals</a></li>
                                <li><a href="{{ route('shop', ['sort' => 'popular']) }}">Best sellers</a></li>
                                <li><a href="{{ route('shop', ['limited' => 1]) }}">Limited edition</a></li>
                                <li><a href="{{ route('shop', ['sale' => 1]) }}">On sale</a></li>
                                <li><a href="{{ route('wishlist') }}">Your wishlist</a></li>
                            </ul>
                            <div class="mega-note">
                                {!! icon('truck') !!}
                                <span>{{ setting('delivery_time', 'Fast delivery across Bangladesh') }}</span>
                            </div>
                        </div>
                        <div class="mega-features">
                            @foreach ([
                                ['img' => setting('mega_new_image'), 'kicker' => 'Just landed', 'title' => 'New arrivals', 'url' => route('shop', ['sort' => 'newest'])],
                                ['img' => setting('mega_best_image'), 'kicker' => 'Most loved', 'title' => 'Best sellers', 'url' => route('shop', ['sort' => 'popular'])],
                                ['img' => setting('mega_limited_image'), 'kicker' => 'Small runs', 'title' => 'Limited edition', 'url' => route('shop', ['limited' => 1])],
                            ] as $f)
                                <a href="{{ $f['url'] }}" class="mega-feature">
                                    @if ($f['img'])<img src="{{ media($f['img']) }}" alt="" loading="lazy">@endif
                                    <span class="mf-text"><small>{{ $f['kicker'] }}</small><strong>{{ $f['title'] }}</strong></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('shop', ['sort' => 'popular']) }}" class="{{ request('sort') === 'popular' ? 'active' : '' }}">Best sellers</a>
            <a href="{{ route('shop', ['sale' => 1]) }}" class="nav-sale {{ request('sale') ? 'active' : '' }}">Sale</a>
            <a href="{{ route('page', 'our-story') }}" class="{{ request()->is('our-story') ? 'active' : '' }}">Our story</a>
        </nav>

        <div class="header-actions">
            <button class="icon-btn" type="button" x-on:click="openSearch" aria-label="Search">{!! icon('search') !!}</button>
            <a class="icon-btn hide-sm" href="{{ route('wishlist') }}" aria-label="Wishlist">
                {!! icon('heart') !!}
                <span class="count-badge" x-bind:class="wishBadgeClass" x-text="wishCount"></span>
            </a>
            @if ($shopper)
                <a class="icon-btn account-btn" href="{{ route('account') }}" aria-label="My account" title="My account"><span class="avatar-mini">{{ strtoupper(mb_substr($shopper->name, 0, 1)) }}</span></a>
            @else
                <a class="icon-btn" href="{{ route('account.login') }}" aria-label="Sign in or create an account" title="Sign in / Sign up">{!! icon('user') !!}</a>
            @endif
            <a class="icon-btn" href="{{ route('cart') }}" x-on:click="openCart" aria-label="Shopping bag">
                {!! icon('bag') !!}
                <span class="count-badge {{ $cartCount ? '' : 'is-empty' }}" x-bind:class="cartBadgeClass" x-text="cartCount">{{ $cartCount }}</span>
            </a>
        </div>
    </div>
</header>

<main id="main">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="wrap footer-top">
        <div class="footer-brand">
            @if ($light = media(setting('logo_light')))
                <img src="{{ $light }}" alt="{{ $siteName }}" loading="lazy">
            @endif
            <p>{{ setting('site_tagline', 'Premium headwear, made in Bangladesh') }}. International standard, precision fit, uncompromising quality.</p>
            <div class="socials">
                @foreach (['facebook' => 'facebook', 'instagram' => 'instagram', 'youtube' => 'youtube', 'tiktok' => 'x-social'] as $key => $ico)
                    @if ($url = setting($key))
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}">{!! icon($ico) !!}</a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="f-col" x-data="footCol" x-bind:class="colClass">
            <h4><button type="button" class="f-toggle" x-on:click="toggle" x-bind:aria-expanded="expanded">Shop {!! icon('chevron-down') !!}</button></h4>
            <div class="footer-links">
                <a href="{{ route('shop', ['sort' => 'newest']) }}">New arrivals</a>
                <a href="{{ route('shop', ['sort' => 'popular']) }}">Best sellers</a>
                <a href="{{ route('shop', ['sale' => 1]) }}">Sale</a>
                @foreach ($navCollections->take(5) as $c)
                    <a href="{{ route('collection', $c->slug) }}">{{ $c->name }}</a>
                @endforeach
                <a href="{{ route('shop') }}">All products</a>
            </div>
        </div>
        <div class="f-col" x-data="footCol" x-bind:class="colClass">
            <h4><button type="button" class="f-toggle" x-on:click="toggle" x-bind:aria-expanded="expanded">Order support {!! icon('chevron-down') !!}</button></h4>
            <div class="footer-links">
                <a href="{{ route('track') }}">Track your order</a>
                <a href="{{ $shopper ? route('account') : route('account.login') }}">{{ $shopper ? 'My account' : 'Sign in / Sign up' }}</a>
                <a href="{{ route('returns') }}">Return or exchange request</a>
                <a href="{{ route('wishlist') }}">Wishlist</a>
                @if ($hasStores)<a href="{{ route('stores') }}">Store locations</a>@endif
                <a href="{{ route('faq') }}">FAQ</a>
                <a href="{{ route('contact') }}">Contact us</a>
            </div>
        </div>
        <div class="f-col" x-data="footCol" x-bind:class="colClass">
            <h4><button type="button" class="f-toggle" x-on:click="toggle" x-bind:aria-expanded="expanded">Policies {!! icon('chevron-down') !!}</button></h4>
            <div class="footer-links">
                <a href="{{ route('page', 'shipping-policy') }}">Shipping policy</a>
                <a href="{{ route('page', 'return-policy') }}">Return and exchange policy</a>
                <a href="{{ route('page', 'privacy-policy') }}">Privacy policy</a>
                <a href="{{ route('page', 'terms-and-conditions') }}">Terms and conditions</a>
                <a href="{{ route('page', 'our-story') }}">Our story</a>
            </div>
            <div class="footer-contact">
                @if ($v = setting('phone'))<div>{!! icon('phone') !!}<a href="tel:{{ preg_replace('/[^\d+]/', '', $v) }}">{{ $v }}</a></div>@endif
                @if ($v = setting('email'))<div>{!! icon('mail') !!}<a href="mailto:{{ $v }}">{{ $v }}</a></div>@endif
            </div>
        </div>
    </div>
    <div class="wrap footer-bottom">
        <span>&copy; {{ now()->year }} {{ $siteName }}. All rights reserved. Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        @php
            // Only methods the store accepts; the extra logos are switched on in Settings > Store and checkout.
            $payLogos = array_filter([
                'bkash' => setting('bkash_enabled') === '1' ? ['bkash.png', 'bKash'] : null,
                'nagad' => setting('pay_show_nagad') === '1' ? ['nagad.png', 'Nagad'] : null,
                'rocket' => setting('pay_show_rocket') === '1' ? ['rocket.png', 'Rocket'] : null,
                'visa' => setting('pay_show_cards') === '1' ? ['visa.svg', 'Visa'] : null,
                'mastercard' => setting('pay_show_cards') === '1' ? ['mastercard.svg', 'Mastercard'] : null,
            ]);
        @endphp
        <div class="pay-logos" aria-label="Payment methods we accept">
            <span class="pay-label">We accept</span>
            <span class="pay-chip pay-cod">{!! icon('cash') !!} Cash on delivery</span>
            @foreach ($payLogos as $key => [$file, $label])
                <span class="pay-chip pay-{{ $key }}"><img src="{{ asset('assets/pay/'.$file) }}" alt="{{ $label }}" height="22"></span>
            @endforeach
        </div>
    </div>
</footer>

@if ($wa = setting('whatsapp'))
    <a class="wa-float" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">{!! icon('whatsapp') !!}</a>
@endif

{{-- Overlay shared by drawers --}}
<div class="overlay" x-show="overlayOn" x-on:click="closeAll" x-transition.opacity style="display:none"></div>

{{-- Predictive search --}}
<div class="search-panel" x-show="searchOpen" x-on:click.self="closeAll" x-transition.opacity style="display:none" role="dialog" aria-modal="true" aria-label="Search">
    <div class="search-box">
        <div class="wrap">
            <form class="search-form" action="{{ route('shop') }}" method="GET" role="search" x-on:submit="searchSubmit">
                <span class="sf-icon">{!! icon('search') !!}</span>
                <input type="search" name="q" placeholder="Search caps, collections, colours" autocomplete="off" spellcheck="false" aria-label="Search products"
                       role="combobox" aria-autocomplete="list" aria-controls="search-results" aria-expanded="true"
                       data-search-input x-on:input="searchInput" x-on:keydown="searchKey">
                <span class="sf-spin" x-show="searching" style="display:none"><span class="spinner"></span></span>
                <button type="button" class="sf-clear" x-show="hasTerm" x-on:click="clearSearch" style="display:none">Clear</button>
                <kbd class="sf-kbd">Esc</kbd>
                <button type="button" class="icon-btn" x-on:click="closeAll" aria-label="Close search">{!! icon('x') !!}</button>
            </form>

            {{-- Shown before typing --}}
            <div class="search-idle" x-show="idle">
                <div class="si-col">
                    <div class="si-block" data-recent-wrap style="display:none">
                        <div class="si-head"><span>Recent searches</span><button type="button" class="link-btn" data-recent-clear>Clear</button></div>
                        <div class="si-chips" data-recent></div>
                    </div>
                    @if ($searchPopular->isNotEmpty())
                        <div class="si-block">
                            <div class="si-head"><span>Popular searches</span></div>
                            <div class="si-chips">
                                @foreach ($searchPopular as $t)
                                    <button type="button" class="chip" data-term="{{ $t }}">{!! icon('chart', 'icon') !!} {{ $t }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="si-block">
                        <div class="si-head"><span>Collections</span></div>
                        <div class="si-chips">
                            @foreach ($navCollections as $c)
                                <a href="{{ route('collection', $c->slug) }}" class="chip">{{ $c->name }}</a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @if ($searchTrending->isNotEmpty())
                    <div class="si-col">
                        <div class="si-head"><span>Trending now</span></div>
                        <div class="si-products">
                            @foreach ($searchTrending as $p)
                                <a href="{{ $p['url'] }}" class="sr-item">
                                    <img src="{{ $p['image'] }}" alt="" loading="lazy">
                                    <div><div class="sr-cat">{{ $p['category'] }}</div><div class="n">{{ $p['name'] }}</div><div class="p">{{ $p['price'] }}</div></div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Live results --}}
            <div class="search-results" id="search-results" role="listbox" data-search-results x-show="hasTerm" style="display:none"></div>

            <div class="search-foot">
                <span><kbd>&uarr;</kbd><kbd>&darr;</kbd> to move</span>
                <span><kbd>Enter</kbd> to open</span>
                <span><kbd>/</kbd> to search from anywhere</span>
            </div>
        </div>
    </div>
</div>

{{-- Mobile nav --}}
<aside class="drawer left" x-bind:class="navClass" aria-label="Menu">
    <div class="drawer-head">
        <h3>Menu</h3>
        <button class="icon-btn" type="button" x-on:click="closeAll" aria-label="Close menu">{!! icon('x') !!}</button>
    </div>
    <div class="drawer-body mobile-nav">
        <a href="{{ route('shop', ['sort' => 'newest']) }}">New in {!! icon('chevron-right') !!}</a>
        <a href="{{ route('shop') }}">Shop all {!! icon('chevron-right') !!}</a>
        <div class="sub">
            @foreach ($navCollections as $c)
                <a href="{{ route('collection', $c->slug) }}">{{ $c->name }}</a>
            @endforeach
        </div>
        <a href="{{ route('shop', ['sort' => 'popular']) }}">Best sellers {!! icon('chevron-right') !!}</a>
        <a href="{{ route('shop', ['sale' => 1]) }}">Sale {!! icon('chevron-right') !!}</a>
        @if ($shopper)
            <a href="{{ route('account') }}">My account {!! icon('chevron-right') !!}</a>
        @else
            <a href="{{ route('account.login') }}">Sign in / Sign up {!! icon('chevron-right') !!}</a>
        @endif
        <a href="{{ route('wishlist') }}">Wishlist {!! icon('chevron-right') !!}</a>
        @if ($hasStores)<a href="{{ route('stores') }}">Stores {!! icon('chevron-right') !!}</a>@endif
        <a href="{{ route('page', 'our-story') }}">Our story {!! icon('chevron-right') !!}</a>
        <a href="{{ route('contact') }}">Contact {!! icon('chevron-right') !!}</a>
    </div>
</aside>

{{-- Cart drawer (filled by AJAX) --}}
<aside class="drawer" x-bind:class="cartClass" aria-label="Shopping bag">
    <div class="drawer-head">
        <h3>Your bag</h3>
        <button class="icon-btn" type="button" x-on:click="closeAll" aria-label="Close bag">{!! icon('x') !!}</button>
    </div>
    <div class="drawer-content" data-cart-body x-on:click="cartAction">
        <div class="qv-loading"><span class="spinner"></span></div>
    </div>
</aside>

{{-- Quick view modal --}}
<div class="modal" x-show="quickOpen" x-on:click.self="closeAll" style="display:none" role="dialog" aria-modal="true" aria-label="Quick view">
    <div class="modal-box modal-lg">
        <button class="icon-btn modal-x" type="button" x-on:click="closeAll" aria-label="Close">{!! icon('x') !!}</button>
        <div data-quick-body></div>
    </div>
</div>

{{-- Size guide --}}
@if ($guide = setting('size_guide'))
    <div class="modal" x-show="guideOpen" x-on:click.self="closeAll" style="display:none" role="dialog" aria-modal="true" aria-label="Size guide">
        <div class="modal-box">
            <button class="icon-btn modal-x" type="button" x-on:click="closeAll" aria-label="Close">{!! icon('x') !!}</button>
            <span class="eyebrow">Fit</span>
            <h3 class="title-md">Size guide</h3>
            <div class="prose" style="margin:0;font-size:16px">{!! $guide !!}</div>
        </div>
    </div>
@endif

{{-- Phone bottom bar --}}
<nav class="bottom-nav" aria-label="Quick links">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{!! icon('home') !!}<span>Home</span></a>
    <a href="{{ route('shop') }}" class="{{ request()->routeIs('shop', 'collection', 'product') ? 'active' : '' }}">{!! icon('grid') !!}<span>Shop</span></a>
    <button type="button" x-on:click="openSearch">{!! icon('search') !!}<span>Search</span></button>
    <a href="{{ route('wishlist') }}" class="{{ request()->routeIs('wishlist') ? 'active' : '' }}">{!! icon('heart') !!}<span>Wishlist</span><b class="bn-badge" x-bind:class="wishBadgeClass" x-text="wishCount"></b></a>
    <a href="{{ route('cart') }}" x-on:click="openCart" class="{{ request()->routeIs('cart') ? 'active' : '' }}">{!! icon('bag') !!}<span>Bag</span><b class="bn-badge {{ $cartCount ? '' : 'is-empty' }}" x-bind:class="cartBadgeClass" x-text="cartCount">{{ $cartCount }}</b></a>
</nav>

<div class="toast" x-bind:class="toastClass" role="status" aria-live="polite"><span x-text="toastMsg"></span></div>

<script nonce="{{ $cspNonce ?? '' }}">
    window.EE = {
        csrf: @json(csrf_token()),
        cartCount: {{ (int) $cartCount }},
        routes: {
            add: @json(route('cart.add')),
            update: @json(route('cart.update')),
            remove: @json(route('cart.remove')),
            drawer: @json(route('cart.drawer')),
            suggest: @json(route('search.suggest')),
            ids: @json(route('products.ids')),
        },
        flash: @json(session('success')),
        flashError: @json(session('error')),
    };
</script>
<script src="{{ asset('assets/site/ui.js') }}?v={{ filemtime(public_path('assets/site/ui.js')) }}" defer></script>
<script src="{{ asset('assets/vendor/alpine-csp.min.js') }}?v=3.17.4" defer></script>
@stack('scripts')
</body>
</html>
