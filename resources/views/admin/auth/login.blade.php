<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in | {{ setting('site_name', config('app.name')) }}</title>
    @if (logo_url())
        <link rel="icon" type="image/png" href="{{ logo_url() }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side" style="--auth-img:url('{{ media(setting('home_story_image')) }}')">
        <div class="d-flex align-items-center gap-2">
            @if ($ll = media(setting('logo_light')) ?: logo_url())<img src="{{ $ll }}" alt="" style="height:48px">@endif
            <span class="fs-3 fw-semibold">{{ setting('site_name') }}</span>
        </div>
        <div>
            <h1>Manage orders, products and your storefront from one place.</h1>
            <p class="opacity-75 mt-3 mb-0">{{ setting('site_tagline') }}</p>
        </div>
        <div class="small opacity-50">Developed by Fara IT Fusion Ltd.</div>
    </div>
    <div class="auth-form">
        <div class="inner">
            <h2 class="mb-1">Sign in</h2>
            <p class="text-secondary mb-4">Use your admin account to continue.</p>
            @include('admin.partials.alerts')
            <form method="POST" action="{{ route('admin.login.submit') }}" autocomplete="off">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <label class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" name="remember" value="1">
                    <span class="form-check-label">Keep me signed in</span>
                </label>
                <button class="btn btn-primary w-100 justify-content-center">Sign in</button>
            </form>
            <a href="{{ route('home') }}" class="d-inline-block mt-4 text-secondary small">Back to website</a>
        </div>
    </div>
</div>
</body>
</html>
