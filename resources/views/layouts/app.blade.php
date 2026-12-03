<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Business Process Simulator') · Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="inner">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">Abdallah Elhasany<small>Process Simulator</small></a>
        @auth
            <nav class="nav">
                <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
                <a href="{{ route('processes.index') }}" @class(['active' => request()->routeIs('processes.*')])>Processes</a>
            </nav>
            <span class="spacer"></span>
            <span class="muted small">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="btn quiet small" type="submit">Sign out</button></form>
        @endauth
    </div>
</header>
<main>
    @if (session('status'))<div class="alert">{{ session('status') }}</div>@endif
    @yield('content')
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
@stack('scripts')
<script>
document.querySelectorAll('table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (h) { return h.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
            if (td.tagName === 'TD' && heads[i] && td.colSpan < 2) { td.setAttribute('data-label', heads[i]); }
        });
    });
});
</script>
</body>
</html>
