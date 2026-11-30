@php
    [$portalRoute, $portalLabel, $portalIcon] = match (auth()->user()->role) {
        'seller' => ['seller.books.index', 'Seller Studio', 'overview'],
        'admin' => ['admin.dashboard', 'Admin Panel', 'overview'],
        default => ['library', 'My Library', 'books'],
    };
@endphp
<details data-profile-menu class="group relative">
    <summary aria-label="Profile menu" aria-controls="profile-panel" aria-expanded="false" class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-2.5 py-1.5 text-sm font-semibold text-white transition hover:bg-white/10 [&::-webkit-details-marker]:hidden">
        <span class="grid h-7 w-7 place-items-center rounded-full bg-teal-700 text-xs font-bold text-teal-50" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <span>Profile</span><svg class="h-3.5 w-3.5 text-slate-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div id="profile-panel" class="absolute right-0 top-full z-50 mt-3 w-72 max-w-[calc(100vw-2.5rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-800 shadow-xl shadow-slate-950/15">
        <div class="border-b border-slate-100 p-4"><p class="break-words text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p><p class="mt-1 truncate text-xs text-slate-500">{{ auth()->user()->email }}</p><span class="status-pill mt-3 bg-teal-50 capitalize text-teal-800">{{ auth()->user()->role }} account</span></div>
        <div class="p-2"><a class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-teal-50 hover:text-teal-800" href="{{ route($portalRoute) }}">@include('layouts.sidebar-icon', ['icon'=>$portalIcon])<span class="flex-1">{{ $portalLabel }}</span><span aria-hidden="true">→</span></a></div>
        <form class="border-t border-slate-100 p-2" method="POST" action="{{ route('logout') }}">@csrf<button class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-700" type="submit"><svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4H4v16h5m5-12 4 4-4 4m-6-4h13"/></svg>Logout</button></form>
    </div>
</details>
