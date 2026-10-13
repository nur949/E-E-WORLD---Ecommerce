<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') | {{ setting('site_name', config('app.name')) }} Admin</title>
    @if (logo_url())
        <link rel="icon" type="image/png" href="{{ logo_url() }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
    @stack('head')
</head>
<body>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg navbar-dark" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <a href="{{ route('admin.dashboard') }}" class="navbar-brand navbar-brand-autodark d-flex align-items-center gap-2">
                @if ($l = media(setting('logo_light')) ?: logo_url())
                    <img src="{{ $l }}" alt="{{ setting('site_name') }}" class="brand-logo">
                @endif
                <span class="fs-4 fw-semibold text-white">{{ setting('site_name', 'Admin') }}</span>
            </a>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <ul class="navbar-nav pt-lg-2">
                    <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">{!! icon('home') !!} Dashboard</a>
                    </li>
                    <div class="nav-section">Sales</div>
                    <li class="nav-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.orders.index') }}">{!! icon('receipt') !!} Orders
                            @if ($pendingOrders)<span class="badge bg-warning text-dark">{{ $pendingOrders }}</span>@endif
                        </a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.messages.index') }}">{!! icon('mail') !!} Messages
                            @if ($unreadMessages)<span class="badge bg-warning text-dark">{{ $unreadMessages }}</span>@endif
                        </a>
                    </li>
                    @foreach (config('admin.menu') as $section => $keys)
                        <div class="nav-section">{{ $section }}</div>
                        @foreach ($keys as $key)
                            @php $r = config("admin.resources.$key"); @endphp
                            <li class="nav-item {{ request()->route('resource') === $key ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.resource.index', $key) }}">{!! icon($r['icon']) !!} {{ $r['title'] }}
                                    @if (! empty($navBadges[$key]))<span class="badge bg-warning text-dark">{{ $navBadges[$key] }}</span>@endif
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                    <div class="nav-section">System</div>
                    <li class="nav-item {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.settings') }}">{!! icon('settings') !!} Site settings</a>
                    </li>
                    @if (auth()->user()->role === 'admin')
                        <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('admin.users.index') }}">{!! icon('users') !!} Admin users</a>
                        </li>
                    @endif
                    <li class="nav-item mb-4">
                        <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener">{!! icon('arrow-up-right') !!} View website</a>
                    </li>
                </ul>
            </div>
        </div>
    </aside>

    <header class="navbar navbar-expand-md d-print-none bg-white border-bottom">
        <div class="container-xl">
            <form action="{{ route('admin.orders.index') }}" class="d-none d-md-flex" style="max-width:320px;width:100%">
                <div class="input-icon w-100">
                    <span class="input-icon-addon">{!! icon('search') !!}</span>
                    <input type="text" name="q" class="form-control" placeholder="Search orders, phone, name">
                </div>
            </form>
            <div class="navbar-nav flex-row order-md-last ms-auto">
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link d-flex lh-1 text-reset p-0 gap-2" data-bs-toggle="dropdown" aria-label="Open user menu">
                        @if (auth()->user()->avatar)
                            <span class="avatar avatar-sm" style="background-image:url({{ media(auth()->user()->avatar) }})"></span>
                        @else
                            <span class="avatar avatar-sm bg-dark-lt">{{ strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}</span>
                        @endif
                        <div class="d-none d-xl-block ps-1">
                            <div>{{ auth()->user()->name }}</div>
                            <div class="mt-1 small text-secondary">{{ ucfirst(auth()->user()->role) }}</div>
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                        <a href="{{ route('admin.profile') }}" class="dropdown-item">My profile</a>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="dropdown-item">Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">@yield('pretitle', 'Admin panel')</div>
                        <h2 class="page-title">@yield('title', 'Dashboard')</h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none">
                        <div class="btn-list">@yield('actions')</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                @include('admin.partials.alerts')
                @yield('content')
            </div>
        </div>
        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl text-secondary small">
                {{ setting('site_name') }} admin panel. Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a>
            </div>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/js/tabler.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    // Rich text editors keep a hidden input in sync.
    document.querySelectorAll('[data-richtext]').forEach(function (holder) {
        const input = document.getElementById(holder.dataset.richtext);
        const quill = new Quill(holder, {
            theme: 'snow',
            modules: { toolbar: [[{ header: [2, 3, 4, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'blockquote'], ['clean']] }
        });
        quill.root.innerHTML = input.value;
        quill.on('text-change', function () { input.value = quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML; });
    });

    // Toggle switches in tables save instantly.
    document.querySelectorAll('[data-toggle-url]').forEach(function (el) {
        el.addEventListener('change', function () {
            fetch(el.dataset.toggleUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ field: el.dataset.field }) })
                .then(r => r.ok ? r.json() : Promise.reject())
                .then(d => { el.checked = d.value; })
                .catch(() => { el.checked = !el.checked; alert('Could not save. Please refresh and try again.'); });
        });
    });

    // Confirm deletes.
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });

    // Live preview for image inputs.
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            const img = document.getElementById(input.dataset.preview);
            if (img && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.classList.remove('d-none'); }
        });
    });

    // Auto slug from source field while slug is untouched.
    document.querySelectorAll('[data-slug-source]').forEach(function (slug) {
        const src = document.querySelector('[name="' + slug.dataset.slugSource + '"]');
        if (!src) return;
        let touched = slug.value !== '';
        slug.addEventListener('input', () => touched = true);
        src.addEventListener('input', function () {
            if (touched) return;
            slug.value = src.value.toLowerCase().normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-');
        });
    });

    // Key/value rows.
    document.querySelectorAll('[data-kv]').forEach(function (wrap) {
        const name = wrap.dataset.kv;
        wrap.addEventListener('click', function (e) {
            if (e.target.closest('[data-kv-remove]')) { e.target.closest('.kv-row').remove(); }
            if (e.target.closest('[data-kv-add]')) {
                const row = document.createElement('div');
                row.className = 'kv-row';
                row.innerHTML = '<input class="form-control" name="' + name + '_keys[]"><input class="form-control" name="' + name + '_values[]"><button type="button" class="btn btn-outline-danger btn-icon" data-kv-remove aria-label="Remove">&times;</button>';
                row.children[0].placeholder = wrap.dataset.kvKey || 'Label';
                row.children[1].placeholder = wrap.dataset.kvValue || 'Value';
                wrap.querySelector('[data-kv-rows]').appendChild(row);
            }
        });
    });

    // Remove gallery images.
    document.querySelectorAll('[data-gallery-delete]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!confirm('Remove this image?')) return;
            fetch(btn.dataset.galleryDelete, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
                .then(r => r.ok && btn.closest('.g-item').remove());
        });
    });
</script>
@stack('scripts')
</body>
</html>
