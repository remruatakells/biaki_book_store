<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Discover and buy digital books from Mizo authors.">
    <title>@yield('title', 'Mizo E-Books')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper text-slate-800">
    <a class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-ink" href="#main-content">Skip to content</a>
    <nav class="sticky top-0 z-30 border-b border-white/10 bg-ink text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-3">
            <a href="{{ route('books.index') }}" class="flex items-center gap-3 rounded-lg">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gold text-xl text-ink" aria-hidden="true">✦</span>
                <span><b class="block text-lg">Mizo E-Books</b><small class="text-slate-300">Read. Learn. Grow.</small></span>
            </a>
            <div class="flex flex-wrap items-center gap-1 text-sm">
                @auth
                    @if(auth()->user()->role === 'buyer')<a class="rounded-lg px-3 py-2 hover:bg-white/10" href="{{ route('library') }}">My Library</a>@endif
                    @if(auth()->user()->isSeller())<a class="rounded-lg px-3 py-2 hover:bg-white/10" href="{{ route('seller.books.index') }}">Seller Studio</a>@endif
                    @if(auth()->user()->isAdmin())<a class="rounded-lg px-3 py-2 hover:bg-white/10" href="{{ route('admin.dashboard') }}">Admin Panel</a>@endif
                    <span class="hidden rounded-full bg-white/10 px-3 py-1.5 md:inline">{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf <button class="rounded-lg border border-white/30 px-3 py-2 hover:bg-white hover:text-ink">Logout</button></form>
                @else
                    <a class="rounded-lg px-3 py-2 hover:bg-white/10" href="{{ route('login') }}">Login</a>
                    <a class="rounded-lg bg-gold px-4 py-2 font-semibold text-ink hover:bg-amber-300" href="{{ route('register') }}">Get started</a>
                @endauth
            </div>
        </div>
    </nav>
    <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-5 py-8">
        @if(session('success'))<div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">✓ {{ session('success') }}</div>@endif
        @if(session('error'))<div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-800">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
    <footer class="mt-14 border-t bg-white"><div class="mx-auto flex max-w-7xl flex-col justify-between gap-2 px-5 py-7 text-sm text-slate-500 sm:flex-row"><span>© {{ date('Y') }} Mizo E-Books</span><span>Safe digital downloads for every reader</span></div></footer>
</body>
</html>
