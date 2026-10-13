@extends('layouts.site')
@section('title', $category ? ($category->meta_title ?: $category->name.' Caps') : (request('q') ? 'Search: '.request('q') : (request('sale') ? 'Sale' : 'Shop All Caps')))
@section('description', $category ? ($category->meta_description ?: $category->description) : setting('meta_description'))
@section('body_class', 'page-shop')

@section('content')
@include('site.partials.shop-hero')

<section class="section-sm" x-data="shopFilters" data-next="{{ $products->nextPageUrl() }}">
    <div class="wrap">
        {{-- Collection chips (AJAX) --}}
        <div class="chip-row" data-chips>
            <a href="{{ route('shop') }}" data-collection="" class="chip {{ $category ? '' : 'active' }}">All caps</a>
            @foreach ($collections as $c)
                <a href="{{ route('collection', $c->slug) }}" data-collection="{{ $c->slug }}" class="chip {{ $category?->id === $c->id ? 'active' : '' }}">{{ $c->name }} <sup>{{ $c->products_count }}</sup></a>
            @endforeach
        </div>

        <div class="shop-layout">
            <aside class="filters" x-bind:class="filtersClass" aria-label="Filters">
                <div class="filter-close-row">
                    <h3>Filter</h3>
                    <button type="button" class="icon-btn" x-on:click="closeFilters" aria-label="Close filters">{!! icon('x') !!}</button>
                </div>

                @if ($colors->isNotEmpty())
                    <div class="filter-block">
                        <h4>Colour</h4>
                        <div class="color-filter" x-data="moreList" x-bind:class="listClass">
                            <a href="#" data-filter-link="color" data-value="" class="{{ request('color') ? '' : 'active' }}"><i style="background:conic-gradient(#1c2741,#a3232b,#d6b443,#3f5b3a,#1c2741)"></i>Any colour</a>
                            @foreach ($colors as $c)
                                <a href="#" data-filter-link="color" data-value="{{ $c['name'] }}" class="{{ request('color') === $c['name'] ? 'active' : '' }} {{ $loop->index >= 9 ? 'extra' : '' }}"><i style="background: {{ $c['hex'] }}"></i>{{ $c['name'] }}<span class="cnt">{{ $c['count'] }}</span></a>
                            @endforeach
                            @if ($colors->count() > 9)
                                <button type="button" class="link-btn" x-on:click="toggle" x-text="label">More colours</button>
                            @endif
                        </div>
                    </div>
                @endif

                <form method="GET" action="{{ url()->current() }}" data-filter-form x-on:change="apply" x-on:input="priceInput" x-on:submit.prevent="apply">
                    <div class="filter-block">
                        <h4>Price</h4>
                        <div class="price-filter">
                            <input class="input sm" type="number" name="min" min="0" inputmode="numeric" placeholder="Min" value="{{ request('min') }}" aria-label="Minimum price">
                            <span class="muted">to</span>
                            <input class="input sm" type="number" name="max" min="0" inputmode="numeric" placeholder="Max" value="{{ request('max') }}" aria-label="Maximum price">
                        </div>
                    </div>
                    <div class="filter-block">
                        <h4>Show only</h4>
                        <label class="check"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> In stock</label>
                        <label class="check"><input type="checkbox" name="sale" value="1" @checked(request()->boolean('sale'))> On sale</label>
                        <label class="check"><input type="checkbox" name="limited" value="1" @checked(request()->boolean('limited'))> Limited edition</label>
                    </div>
                    <button type="button" class="btn btn-outline btn-block btn-sm" data-unset="all">Clear filters</button>
                </form>
            </aside>

            <div class="shop-main">
                <div class="shop-toolbar">
                    <button type="button" class="btn btn-outline btn-sm filter-open" x-on:click="openFilters">{!! icon('sliders') !!} Filter</button>
                    <span class="count" aria-live="polite" x-text="label">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                    <div class="toolbar-right">
                        <span class="spinner sm" x-show="loading" style="display:none" aria-hidden="true"></span>
                        <label class="sr-only" for="sort">Sort by</label>
                        <select id="sort" name="sort" class="select" style="height:42px;width:auto" x-on:change="sort">
                            @foreach ($sorts as $key => $label)
                                <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div data-active-filters>@include('site.partials.shop-active')</div>

                <div class="product-grid shop-grid" data-shop-grid x-bind:class="gridClass">
                    @include('site.partials.product-grid', ['products' => $products])
                </div>
                <div class="center-row" x-show="hasNext" @unless ($products->hasMorePages()) style="display:none" @endunless>
                    <button type="button" class="btn btn-outline" x-on:click="more" x-bind:class="moreClass">Load more {!! icon('chevron-down', 'icon icon-end') !!}</button>
                </div>
                <noscript>{{ $products->links('site.partials.pagination') }}</noscript>
            </div>
        </div>
    </div>
</section>
@endsection
