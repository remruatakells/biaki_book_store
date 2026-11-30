<div data-seller-live-region data-seller-orders-region>
<span data-orders-page="{{ $purchases->currentPage() }}" hidden></span>
<div class="mb-8"><p class="eyebrow">Seller studio</p><h1 class="page-title mt-2">Orders</h1><p class="page-subtitle">Find an order, check its progress and update delivery. COD collection is confirmed after delivery.</p></div>
<form class="card mb-4 flex flex-wrap gap-3 p-4" method="GET" role="search" aria-label="Search orders">
    <input type="hidden" name="request" value="{{ $requestFilter }}"><input type="hidden" name="delivery" value="{{ $delivery }}"><label class="sr-only" for="order-search">Book, buyer, order or tracking number</label><input id="order-search" class="form-input min-w-0 flex-1 basis-52" type="search" name="q" maxlength="100" value="{{ $search }}" placeholder="Search book, buyer, order or tracking number…"><button class="btn-primary" type="submit">Search</button>@if($search !== '' || $delivery !== '' || $requestFilter !== '')<a class="btn-secondary" href="{{ route('seller.orders.index') }}">Clear filters</a>@endif
</form>
<nav aria-label="Filter orders by delivery status" class="mb-4 flex flex-wrap gap-2">
    @foreach(['all'=>'All orders','pending'=>'Order placed','processing'=>'Processing','packed'=>'Packed','shipped'=>'Shipped','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $key=>$label)
    @php($selected = $key === 'all' ? $delivery === '' : $delivery === $key)
    <a class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 py-2 transition {{ $selected ? 'border-teal-700 bg-teal-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' }}" href="{{ route('seller.orders.index', array_filter(['delivery'=>$key === 'all' ? '' : $key, 'q'=>$search, 'request'=>$requestFilter], fn ($value) => $value !== '')) }}" @if($selected) aria-current="page" @endif>
        <span class="text-xs font-semibold sm:text-sm">{{ $label }}</span><span data-order-count="{{ $key }}" class="rounded-md px-1.5 py-0.5 text-xs font-bold {{ $selected ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ number_format($counts[$key]) }}</span>
    </a>
    @endforeach
    <a class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold {{ $requestFilter !== '' ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-slate-200 bg-white text-slate-700' }}" href="{{ route('seller.orders.index', array_filter(['q'=>$search, 'request'=>$requestFilter === '' ? 'pending' : ''], fn ($value) => $value !== '')) }}" @if($requestFilter !== '') aria-current="page" @endif>Cancellation requests <span data-cancellation-count class="rounded-md bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">{{ $requestCount }}</span></a>
</nav>
<p class="mb-4 text-sm text-slate-500">{{ number_format($purchases->total()) }} {{ $purchases->total() === 1 ? 'order' : 'orders' }}{{ $delivery !== '' ? ' in this status' : ' in total' }} · {{ $search !== '' ? 'Counts match your search.' : ($requestFilter !== '' ? 'Counts match pending cancellation requests.' : 'Counts cover all your physical-book orders.') }}</p>
@if($requestFilter !== '')<p class="mb-4 text-sm font-semibold text-amber-800">Showing cancellation requests awaiting review.</p>@endif
<section class="card divide-y divide-slate-100 overflow-hidden" aria-label="Order list">
    @forelse($purchases as $purchase)
    <article data-seller-order-row="{{ $purchase->id }}" class="flex flex-wrap items-center gap-4 p-4 sm:p-5 xl:flex-nowrap">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-700" aria-hidden="true">@include('layouts.sidebar-icon', ['icon'=>'orders'])</span>
        <div class="min-w-0 flex-1 basis-48"><h2 class="break-words text-sm font-bold text-slate-900">#{{ $purchase->id }} · {{ $purchase->book->title }}</h2><p class="mt-1 text-xs text-slate-500">{{ $purchase->user->name }} · Qty {{ $purchase->quantity }} · {{ $purchase->created_at->format('d M Y') }}</p></div>
        <div class="flex w-full flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 xl:w-auto xl:flex-nowrap xl:justify-end xl:border-0 xl:pt-0">
            <div class="flex flex-wrap gap-2"><span class="status-pill {{ $purchase->delivery_status === 'cancelled' ? 'bg-slate-100 text-slate-500' : 'bg-teal-50 text-teal-800' }}">{{ ucfirst(str_replace('_',' ',$purchase->delivery_status)) }}</span>@if($purchase->hasPendingCancellation())<span class="status-pill bg-amber-50 text-amber-800">Cancellation requested</span>@else<span class="status-pill {{ $purchase->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($purchase->status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-500') }}">{{ ucfirst($purchase->status) }}</span>@endif</div>
            <div class="text-right"><p class="text-sm font-bold">₹{{ number_format($purchase->amount,2) }}</p><p class="mt-1 text-xs text-slate-400">{{ $purchase->payment_method === 'cod' ? 'COD' : 'Prepaid' }}</p></div>
            <button type="button" class="btn-primary gap-2 whitespace-nowrap" data-seller-book-url="{{ route('seller.orders.show', $purchase) }}" aria-haspopup="dialog" aria-controls="seller-book-dialog" aria-label="View details for order {{ $purchase->id }}">Details →</button>
        </div>
    </article>
    @empty<div class="p-10 text-center"><h2 class="font-bold text-slate-800">No matching orders</h2><p class="mt-2 text-sm text-slate-500">Try another search or delivery status.</p></div>@endforelse
</section>
<div class="mt-8">{{ $purchases->links() }}</div>
</div>
