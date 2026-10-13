{{-- Limited edition: editorial catalogue layout --}}
@if (section_on('home_limited_show') && $limited->isNotEmpty())
    <section class="section">
        <div class="wrap">
            <div class="edition slider" x-data="slider" style="--per: 3; --per-md: 2.2; --per-sm: 1.3; --gap: 28px">
                <div class="edition-intro">
                    <p class="edition-kicker">Limited edition</p>
                    <h2 class="edition-title">{{ setting('home_limited_title', 'The Limited Edition') }}</h2>
                    @if ($t = setting('home_limited_text'))<p class="edition-text">{{ $t }}</p>@endif
                    <dl class="edition-facts">
                        <div><dt>Pieces</dt><dd>{{ $limited->count() }}</dd></div>
                        <div><dt>Restock</dt><dd>Never in the same shade</dd></div>
                    </dl>
                    <div class="edition-nav">
                        <a href="{{ route('shop', ['limited' => 1]) }}" class="edition-link">Shop the edition</a>
                        <span class="edition-arrows">
                            <button type="button" x-on:click="prev" aria-label="Previous">&larr;</button>
                            <button type="button" x-on:click="next" aria-label="Next">&rarr;</button>
                        </span>
                    </div>
                </div>
                <div class="edition-rail">
                    <div class="slider-track" data-track>
                        @foreach ($limited as $p)
                            <article class="slide edition-item">
                                <a href="{{ route('product', $p->slug) }}" class="ei-media">
                                    <img src="{{ media($p->image) }}" alt="{{ $p->name }}" loading="lazy" draggable="false">
                                </a>
                                <div class="ei-meta">
                                    <span class="ei-no">No. {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    @if (! $p->in_stock)
                                        <span class="ei-stock out">Sold out</span>
                                    @elseif ($p->stock <= (int) setting('low_stock_threshold', 5))
                                        <span class="ei-stock">{{ $p->stock }} left</span>
                                    @endif
                                </div>
                                <h3 class="ei-name"><a href="{{ route('product', $p->slug) }}">{{ $p->name }}</a></h3>
                                <div class="ei-foot">
                                    <span class="price"><span class="now">{{ money($p->final_price) }}</span>@if ($p->on_sale)<del>{{ money($p->price) }}</del>@endif</span>
                                    <button type="button" class="ei-quick" data-quick="{{ route('product.quick', $p->slug) }}">Quick view</button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

