<div class="mt-auto shrink-0 border-t border-white/5 bg-black/10 p-4">
    <div class="flex items-center justify-between gap-4 lg:block">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-white/10 bg-gradient-to-br from-teal-700 to-slate-800 text-sm font-bold text-teal-100" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <div class="min-w-0"><p class="break-words text-sm font-semibold text-white">{{ auth()->user()->name }}</p><p class="mt-0.5 text-xs capitalize text-slate-400">{{ auth()->user()->role }} account</p></div>
        </div>
        <form class="shrink-0 lg:mt-4" method="POST" action="{{ route('logout') }}">@csrf<button class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl border border-white/15 px-4 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white" type="submit"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 4H4v16h5m5-12 4 4-4 4m-6-4h13"/></svg>Logout</button></form>
    </div>
</div>
