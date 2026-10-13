{{-- Page header photo: a given image, else the default page header image from settings. --}}
@php
    $heroImg = ($img ?? null) ?: (media(setting('page_hero_image')) ?: media(setting('home_quality_image')));
@endphp
@if ($heroImg)
    <img class="ph-bg {{ $fit ?? '' }}" src="{{ $heroImg }}" alt="" fetchpriority="high">
    <span class="ph-shade" aria-hidden="true"></span>
@endif
