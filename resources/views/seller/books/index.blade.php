@extends('layouts.portal')
@section('title', 'Seller Studio · Biaki Book Store')
@section('content')
<div data-seller-live-region>
<div class="mb-7 flex flex-wrap items-center justify-between gap-4"><div><p class="eyebrow">Seller studio</p><h1 class="page-title mt-2">Your store at a glance</h1><p class="page-subtitle">A clear view of your books, orders and collections.</p></div><a class="btn-primary" href="{{ route('seller.catalogue') }}">Manage catalogue →</a></div>
<section aria-label="Store summary" class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        ['Payment collected', '₹'.number_format($stats['earnings'], 2), $stats['sales'].' paid orders', 'text-emerald-700', route('seller.payments', ['status'=>'paid'])],
        ['Awaiting payment', '₹'.number_format($stats['awaiting'], 2), $stats['awaiting_count'].' pending orders', 'text-amber-700', route('seller.payments', ['status'=>'pending'])],
        ['Total orders', number_format($stats['orders']), 'All purchase records', 'text-slate-900', route('seller.payments')],
        ['Your books', number_format($stats['total']), $stats['live'].' live · '.$stats['pending'].' in review', 'text-teal-700', route('seller.catalogue')],
    ] as [$label,$value,$detail,$color,$url])
    <a class="card min-w-0 p-5 transition hover:border-teal-300" href="{{ $url }}"><p class="text-xs font-semibold text-slate-500">{{ $label }} <span aria-hidden="true">↗</span></p><p class="mt-3 break-words text-2xl font-bold {{ $color }}">{{ $value }}</p><p class="mt-2 text-xs text-slate-400">{{ $detail }}</p></a>
    @endforeach
</section>
<p class="mb-7 text-xs text-slate-500">Collected totals include GST and delivery charges. Refunded orders are excluded from collections.</p>
<section class="card mb-7 p-5 sm:p-6" aria-label="Next actions">
    <div class="flex items-center gap-2"><span class="h-2 w-2 rounded-full {{ $stats['prepare'] + $stats['collect'] + $stats['out_of_stock'] + $stats['requests'] > 0 ? 'bg-amber-400' : 'bg-emerald-500' }}" aria-hidden="true"></span><h2 class="text-sm font-bold">{{ $stats['prepare'] + $stats['collect'] + $stats['out_of_stock'] + $stats['requests'] > 0 ? 'Needs your attention' : 'You’re all caught up' }}</h2></div>
    @if($stats['prepare'] + $stats['collect'] + $stats['out_of_stock'] + $stats['requests'] > 0)
    <div class="mt-4 flex flex-wrap gap-3">
        @foreach([
            ['Cancellation requests',$stats['requests'],'Review buyer cancellation or refund requests',route('seller.orders.index',['request'=>'pending'])],
            ['Orders to prepare',$stats['prepare'],'Placed, processing or packed',route('seller.orders.index')],
            ['COD ready to collect',$stats['collect'],'Delivered, awaiting cash confirmation',route('seller.payments',['collection'=>'ready'])],
            ['Books out of stock',$stats['out_of_stock'],'Restock physical editions',route('seller.catalogue',['stock'=>'out_of_stock'])],
        ] as [$label,$count,$detail,$url])
        @continue($count <= 0)
        <a class="flex flex-1 basis-64 items-center gap-3 rounded-xl bg-slate-50 p-4 transition hover:bg-teal-50" href="{{ $url }}"><span class="grid h-10 min-w-10 shrink-0 place-items-center rounded-lg bg-white px-2 text-lg font-bold {{ $count ? 'text-amber-700' : 'text-slate-400' }}">{{ $count }}</span><span class="min-w-0 flex-1"><span class="block text-sm font-bold text-slate-800">{{ $label }}</span><span class="mt-1 block text-xs leading-5 text-slate-500">{{ $detail }}</span></span><span class="text-slate-400" aria-hidden="true">→</span></a>
        @endforeach
    </div>
    @endif
</section>
<div class="grid items-start gap-5 xl:grid-cols-2">
    <section class="card overflow-hidden"><div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5"><div><h2 class="font-bold">Recently updated books</h2><p class="mt-1 text-xs text-slate-500">Stock, sales and publishing status.</p></div><a class="text-xs font-semibold text-teal-700 hover:underline" href="{{ route('seller.catalogue') }}">View all →</a></div>
        <div class="divide-y divide-slate-100">@forelse($books as $book)
            <button type="button" class="flex w-full items-center gap-3 p-5 text-left transition hover:bg-slate-50" data-seller-book-url="{{ route('seller.books.show', $book) }}" aria-haspopup="dialog" aria-controls="seller-book-dialog" aria-label="View details for {{ $book->title }}">
                @if($book->cover_path)<img class="h-14 w-10 shrink-0 rounded-md object-cover" src="{{ Storage::url($book->cover_path) }}" alt="" loading="lazy">@else<span class="grid h-14 w-10 shrink-0 place-items-center rounded-md bg-ink font-bold text-white" aria-hidden="true">M</span>@endif
                <span class="min-w-0 flex-1"><span class="block break-words text-sm font-bold">{{ $book->title }}</span><span class="mt-1 block text-xs text-slate-500">{{ $book->isPhysical() ? number_format((int)$book->stock).' in stock' : 'Digital PDF' }} · {{ $book->sold_count }} sold</span></span>
                <span class="status-pill shrink-0 {{ $book->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($book->status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700') }}">{{ $book->status === 'pending' ? 'In review' : ucfirst($book->status) }}</span>
            </button>
        @empty<div class="p-8 text-center"><h3 class="font-bold">Your catalogue starts here</h3><p class="mt-2 text-sm text-slate-500">Add a PDF or physical book from your catalogue.</p><a class="btn-primary mt-5" href="{{ route('seller.catalogue') }}">Open catalogue</a></div>@endforelse</div>
    </section>
    <section class="card overflow-hidden"><div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5"><div><h2 class="font-bold">Recent order activity</h2><p class="mt-1 text-xs text-slate-500">Latest purchases and payment status.</p></div><a class="text-xs font-semibold text-teal-700 hover:underline" href="{{ route('seller.payments') }}">View payments →</a></div>
        <div class="divide-y divide-slate-100">@forelse($recentSales as $sale)
            <button type="button" class="flex w-full flex-wrap items-center gap-3 p-5 text-left transition hover:bg-slate-50" data-seller-book-url="{{ route('seller.books.show', $sale->book) }}" aria-haspopup="dialog" aria-controls="seller-book-dialog">
                <span class="min-w-0 flex-1 basis-40"><span class="block break-words text-sm font-bold">{{ $sale->book->title }}</span><span class="mt-1 block text-xs text-slate-500">#{{ $sale->id }} · Qty {{ $sale->quantity }} · {{ $sale->user->name }} · {{ $sale->created_at->format('d M') }}</span></span>
                <span class="text-right"><span class="block text-sm font-bold {{ $sale->status === 'paid' ? 'text-emerald-700' : ($sale->status === 'pending' ? 'text-amber-700' : 'text-rose-700') }}">₹{{ number_format($sale->amount,2) }}</span><span class="mt-1 block text-xs text-slate-500">{{ $sale->payment_method === 'cod' ? 'COD' : 'Prepaid' }} · {{ ucfirst($sale->status) }}</span></span>
            </button>
        @empty<p class="p-8 text-center text-sm text-slate-500">Orders will appear here when buyers purchase your books.</p>@endforelse</div>
    </section>
</div>
</div>
@include('seller.books.dialog')
@endsection
