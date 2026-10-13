@foreach ($products as $product)
    @include('site.partials.product-card')
@endforeach
@if (empty($bare) && count($products) === 0)
    <div class="empty-state" style="grid-column:1/-1">
        {!! icon('cap') !!}
        <p>Nothing here yet. New drops are on the way.</p>
    </div>
@endif
