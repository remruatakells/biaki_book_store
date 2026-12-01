<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Discover PDF and physical books from Mizo authors.">
    <title>@yield('title', 'Biaki Book Store')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper text-slate-800">
    <a class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-ink" href="#main-content">Skip to content</a>
    <nav aria-label="Store navigation" class="sticky top-0 z-30 border-b border-white/10 bg-ink text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-3">
            <a href="{{ route('books.index') }}" class="flex items-center gap-3 rounded-lg">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gold text-lg font-black text-ink" aria-hidden="true">M</span>
                <span><b class="block text-lg">Biaki Book Store</b><small class="text-slate-300">Read. Learn. Grow.</small></span>
            </a>
            <div class="flex flex-wrap items-center gap-1 text-sm">
                @auth
                    @include('layouts.profile-menu')
                @else
                    <a class="rounded-lg px-3 py-2 hover:bg-white/10" href="{{ route('login') }}">Login</a>
                    <a class="rounded-lg bg-gold px-4 py-2 font-semibold text-ink hover:bg-amber-300" href="{{ route('register') }}">Get started</a>
                @endauth
            </div>
        </div>
    </nav>
    <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-5 {{ request()->routeIs('books.*') ? 'py-4 sm:py-5' : 'py-8' }}">
        @if(session('success'))<div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">✓ {{ session('success') }}</div>@endif
        @if(session('error'))<div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-800">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
    <footer class="mt-14 border-t bg-white"><div class="mx-auto flex max-w-7xl flex-col justify-between gap-2 px-5 py-7 text-sm text-slate-500 sm:flex-row"><span>© {{ date('Y') }} Biaki Book Store</span><span>PDF books and physical editions for every reader</span></div></footer>
</body>
</html>
