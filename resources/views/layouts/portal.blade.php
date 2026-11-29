<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'Portal · Mizo E-Books')</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-mist text-slate-800">
<div class="min-h-screen lg:flex">
    <aside class="bg-navy text-slate-300 lg:fixed lg:h-screen lg:w-64">
        <a href="{{ route('books.index') }}" class="flex items-center gap-3 border-b border-white/10 px-6 py-5"><span class="grid h-10 w-10 place-items-center rounded-xl bg-gold font-black text-navy">M</span><span><b class="block text-white">Mizo E-Books</b><small>{{ strtoupper(auth()->user()->role) }} PORTAL</small></span></a>
        <nav aria-label="Portal navigation" class="flex gap-1 overflow-x-auto p-3 lg:block lg:space-y-1 lg:overflow-visible">
            <a class="whitespace-nowrap rounded-xl px-4 py-3 hover:bg-white/10 lg:flex" href="{{ route('books.index') }}">Storefront</a>
            @if(auth()->user()->isAdmin())
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('admin.dashboard')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('admin.dashboard') }}">Overview</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('admin.books.*')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('admin.books.index') }}">Books</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('admin.users.*')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('admin.users.index') }}">Users</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('admin.categories.*')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('admin.categories.index') }}">Categories</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('admin.purchases.*')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('admin.purchases.index') }}">Payments</a>
            @elseif(auth()->user()->isSeller())
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('seller.books.index')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('seller.books.index') }}">Seller Studio</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('seller.catalogue')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('seller.catalogue') }}">Your catalogue</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('seller.payments')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('seller.payments') }}">Payments</a>
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('seller.books.create')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('seller.books.create') }}">Upload book</a>
            @else
                <a class="whitespace-nowrap rounded-xl px-4 py-3 {{ request()->routeIs('library')?'bg-teal text-white':'hover:bg-white/10' }} lg:flex" href="{{ route('library') }}">My Library</a>
            @endif
        </nav>
    </aside>
    <main class="min-w-0 flex-1 lg:ml-64">
        <header class="flex items-center justify-between border-b bg-white px-5 py-3 sm:px-8"><div><p class="text-xs font-bold uppercase tracking-widest text-teal">{{ ucfirst(auth()->user()->role) }} workspace</p><p class="font-semibold text-slate-800">{{ auth()->user()->name }}</p></div><form method="POST" action="{{ route('logout') }}">@csrf <button class="btn-secondary">Logout</button></form></header>
        <div class="p-5 sm:p-8 lg:p-9">@if(session('success'))<div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">✓ {{ session('success') }}</div>@endif @if($errors->any())<div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-800"><p class="font-semibold">Please correct the highlighted details.</p></div>@endif @yield('content')</div>
    </main>
</div>
</body></html>
