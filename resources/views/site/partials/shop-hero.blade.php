@php
    $heading = $category ? $category->name : (request('q') ? 'Results for "'.request('q').'"' : (request('sale') ? 'Sale' : (request('limited') ? 'Limited Edition' : 'Shop All')));
@endphp
<section class="page-hero page-hero-shop on-dark has-img" data-shop-hero>
    @include('site.partials.hero-bg', ['img' => $category ? media($category->banner ?: $category->image) : null, 'fit' => $category && ! $category->banner ? 'ph-side' : ''])
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><span>/</span>
            @if ($category)<a href="{{ route('shop') }}">Shop</a><span>/</span><span>{{ $category->name }}</span>@else<span>Shop</span>@endif
        </nav>
        <h1>{{ $heading }}</h1>
        @if ($category && ($category->tagline || $category->description))
            <p>{{ $category->description ?: $category->tagline }}</p>
        @elseif (! $category && ! request('q'))
            <p>Premium caps built to international standards. Every piece checked by hand.</p>
        @endif
    </div>
</section>
