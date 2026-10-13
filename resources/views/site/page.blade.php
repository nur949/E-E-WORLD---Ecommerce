@extends('layouts.site')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: $page->subtitle)
@section('og_image', media($page->image))

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg', ['img' => media($page->image)])
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>{{ $page->title }}</span></nav>
        <h1>{{ $page->title }}</h1>
        @if ($page->subtitle)<p>{{ $page->subtitle }}</p>@endif
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="prose">{!! $page->content !!}</div>
        @if (in_array($page->slug, ['our-story', 'quality']))
            <div style="text-align:center;margin-top:48px">
                <a href="{{ route('shop') }}" class="btn">Shop the collection {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        @endif
    </div>
</section>
@endsection
