@php
    $role = auth()->user()->role;
    $menu = match ($role) {
        'admin' => [
            ['admin.dashboard', 'Overview', 'overview', ['admin.dashboard']],
            ['admin.books.index', 'Book moderation', 'books', ['admin.books.*']],
            ['admin.users.index', 'Users & roles', 'users', ['admin.users.*']],
            ['admin.categories.index', 'Categories', 'categories', ['admin.categories.*']],
            ['admin.purchases.index', 'Payments', 'payments', ['admin.purchases.*']],
        ],
        'seller' => [
            ['seller.books.index', 'Seller Studio', 'overview', ['seller.books.index']],
            ['seller.catalogue', 'Your catalogue', 'books', ['seller.catalogue', 'seller.books.show', 'seller.books.edit', 'seller.books.create']],
            ['seller.orders.index', 'Orders', 'orders', ['seller.orders.*']],
            ['seller.payments', 'Payments', 'payments', ['seller.payments*']],
        ],
        default => [['library', 'My Library', 'books', ['library', 'purchases.success']]],
    };
@endphp
<aside class="flex flex-col border-r border-white/5 bg-gradient-to-b from-navy to-[#101f35] text-slate-300 lg:fixed lg:inset-y-0 lg:left-0 lg:w-64">
    <div class="flex shrink-0 items-center justify-between gap-3 px-5 py-5 lg:px-6 lg:py-7">
        <a href="{{ route('books.index') }}" class="flex min-w-0 items-center gap-3 rounded-xl">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gold text-lg font-black text-navy shadow-lg shadow-black/10">M</span>
            <span><b class="block text-sm tracking-wide text-white">Biaki Book Store</b><span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-[.2em] text-slate-400">{{ $role }} workspace</span></span>
        </a>
        <button type="button" data-sidebar-toggle aria-expanded="true" aria-controls="workspace-menu" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/15 px-3 text-xs font-semibold text-slate-200 hover:bg-white/10 lg:hidden"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>Menu</button>
    </div>
    <div id="workspace-menu" data-sidebar-panel class="flex min-h-0 flex-1 flex-col">
        <nav aria-label="{{ $role === 'admin' ? 'Admin navigation' : 'Portal navigation' }}" class="min-h-0 flex-1 space-y-6 overflow-y-auto px-3 pb-6 lg:px-4">
            <div><p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.2em] text-slate-500">Workspace</p>
                <div class="space-y-1.5">
                    @foreach($menu as [$route, $label, $icon, $patterns])
                    @php($active = request()->routeIs(...$patterns))
                    <a href="{{ route($route) }}" class="group relative flex min-h-12 items-center gap-3 rounded-xl border px-3 py-2.5 text-sm font-semibold transition {{ $active ? 'border-teal-400/20 bg-teal-500/15 text-teal-100 shadow-sm' : 'border-transparent text-slate-400 hover:border-white/5 hover:bg-white/5 hover:text-white' }}" @if($active) aria-current="page" @endif>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $active ? 'bg-teal-400/15 text-teal-300' : 'bg-white/5 text-slate-500 group-hover:text-slate-200' }}">@include('layouts.sidebar-icon', ['icon'=>$icon])</span>
                        <span class="flex-1">{{ $label }}</span>
                        @if($active)<span class="h-1.5 w-1.5 shrink-0 rounded-full bg-teal-300" aria-hidden="true"></span>@endif
                    </a>
                    @endforeach
                </div>
            </div>
            <div class="border-t border-white/5 pt-5"><p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.2em] text-slate-500">Explore</p><a href="{{ route('books.index') }}" @if(request()->routeIs('books.*')) aria-current="page" @endif class="{{ request()->routeIs('books.*') ? 'bg-teal-500/15 text-teal-100 ring-1 ring-inset ring-teal-400/20' : '' }} group flex min-h-12 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-400 transition hover:bg-white/5 hover:text-white"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/5 text-slate-500 group-hover:text-slate-200">@include('layouts.sidebar-icon', ['icon'=>'store'])</span><span class="flex-1">Storefront</span><span class="text-slate-600" aria-hidden="true">↗</span></a></div>
        </nav>
        @include('layouts.sidebar-account')
    </div>
</aside>
