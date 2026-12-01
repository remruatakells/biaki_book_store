@extends('layouts.portal')
@section('title', 'Payments · Biaki Book Store')
@section('content')
<div data-seller-live-region>
<div class="mb-8"><p class="eyebrow">Seller studio</p><h1 class="page-title mt-2">Payments</h1><p class="page-subtitle">Review prepaid payments and COD collections. Confirm receipt only after you receive the money.</p></div>
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Payment work queues">
    @foreach(['all'=>'All payments', 'ready'=>'COD ready to collect', 'requests'=>'Cancel / refund requests'] as $key=>$label)
    @php($active = $key === 'requests' ? $requestFilter !== '' : ($key === 'ready' ? $collection === 'ready' : $collection === '' && $requestFilter === ''))
    <a class="{{ $active ? 'btn-primary' : 'btn-secondary' }} gap-2" href="{{ route('seller.payments', array_filter(['q'=>$search, 'period'=>$period, 'method'=>$method, 'collection'=>$key === 'ready' ? 'ready' : '', 'request'=>$key === 'requests' ? 'pending' : ''])) }}" @if($active) aria-current="page" @endif>{{ $label }} <span class="rounded-md bg-black/10 px-2 py-0.5 text-xs">{{ $queues[$key] }}</span></a>
    @endforeach
</nav>
<form class="card mb-5 grid items-end gap-4 p-4 sm:grid-cols-2 xl:grid-cols-3" method="GET" role="search" aria-label="Search and filter payments">
    <input type="hidden" name="request" value="{{ $requestFilter }}">
    <div><label class="form-label" for="payment-search">Search payments</label><input id="payment-search" class="form-input" type="search" name="q" maxlength="100" value="{{ $search }}" placeholder="Book, buyer or order number…"></div>
    <label class="form-label mb-0">Period<select class="form-input mt-1" name="period">@foreach(['all'=>'All time','today'=>'Today','week'=>'This week','month'=>'This month'] as $key=>$label)<option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>@endforeach</select></label>
    <label class="form-label mb-0">Payment status<select class="form-input mt-1" name="status" @disabled($collection !== '' || $requestFilter !== '')><option value="">All statuses</option>@foreach(['pending'=>'Pending','paid'=>'Paid','refunded'=>'Refunded','cancelled'=>'Cancelled'] as $key=>$label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></label>
    <label class="form-label mb-0">Payment method<select class="form-input mt-1" name="method"><option value="">All methods</option><option value="prepaid" @selected($method === 'prepaid')>Prepaid</option><option value="cod" @selected($method === 'cod')>Cash on delivery</option></select></label>
    <input type="hidden" name="collection" value="{{ $collection }}">
    <div class="flex flex-wrap gap-2"><button class="btn-primary" type="submit">Apply filters</button>@if($period !== 'all' || $status !== '' || $method !== '' || $search !== '' || $collection !== '' || $requestFilter !== '')<a class="btn-secondary" href="{{ route('seller.payments') }}">Clear filters</a>@endif</div>
</form>
<section class="mb-8 grid gap-4 sm:grid-cols-3">
    @foreach(['paid'=>['Received','text-emerald-700'],'pending'=>['Awaiting payment','text-amber-700'],'refunded'=>['Refunded','text-rose-700']] as $key=>[$label,$color])
    <div class="card min-w-0 p-5"><p class="text-sm font-semibold text-slate-500">{{ $label }}</p><p class="mt-3 break-words text-2xl font-bold {{ $color }}">₹{{ number_format($stats[$key],2) }}</p></div>
    @endforeach
</section>
<section class="card overflow-hidden">
    <div class="border-b border-slate-100 px-6 py-5"><h2 class="text-lg font-bold">{{ $requestFilter !== '' ? 'Requests awaiting review' : ($collection !== '' ? 'Delivered COD awaiting collection' : 'Payment history') }}</h2><p class="mt-1 text-sm text-slate-500">{{ $purchases->total() }} records · Totals follow the period, method, work queue and search; payment status filters the list only.</p></div>
    <div class="divide-y divide-slate-100">
        @forelse($purchases as $purchase)
        <article class="grid items-start gap-4 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_auto]">
            <div><h3 class="font-bold">#{{ $purchase->id }} · {{ $purchase->book->title }}</h3><p class="mt-1 text-sm text-slate-500">{{ $purchase->user->name }} · Qty {{ $purchase->quantity }} · {{ $purchase->created_at->format('d M Y') }}</p><p class="mt-2 text-sm font-semibold">{{ $purchase->payment_method === 'cod' ? 'Cash on delivery' : 'Prepaid payment' }} · ₹{{ number_format($purchase->amount,2) }}</p>
            @if($purchase->subtotal !== null)<details class="mt-3 rounded-xl border border-slate-200 bg-slate-50 text-sm"><summary class="cursor-pointer px-4 py-3 font-semibold text-slate-600">Price breakdown</summary><div class="px-4 pb-4">@include('books.price-breakdown', ['priceDetails' => $purchase->only(['quantity', 'subtotal', 'gst_rate', 'gst_amount', 'shipping_fee', 'amount', 'seller_gstin'])])</div></details>@endif
            </div>

            <div class="flex flex-wrap items-center gap-3 lg:justify-end">
                <span class="status-pill {{ $purchase->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($purchase->status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700') }}">{{ ucfirst($purchase->status) }}</span>
                @if($purchase->status === 'pending' && $purchase->delivery_status !== 'cancelled' && ! $purchase->hasPendingCancellation())
                    @if($purchase->payment_method !== 'cod' || $purchase->delivery_status === 'delivered')
                    <form method="POST" action="{{ route('seller.payments.confirm',$purchase) }}">@csrf @method('PATCH')<button class="btn-primary">{{ $purchase->payment_method === 'cod' ? 'Confirm cash collected' : 'Confirm payment received' }}</button></form>
                    @else<p class="text-sm text-slate-500">Cash collection can be confirmed after delivery.</p>@endif
                @endif
            </div>
            @if($purchase->cancellation_status)<div class="lg:col-span-2">
                @if($purchase->hasPendingCancellation())@include('orders.cancellation-seller')
                @else<details class="rounded-xl border border-slate-200 text-sm"><summary class="cursor-pointer px-4 py-3 font-semibold text-slate-600">Cancellation history · {{ ucfirst($purchase->cancellation_status) }}</summary><div class="px-4 pb-4">@include('orders.cancellation-status')</div></details>@endif
            </div>@endif
        </article>
        @empty<p class="px-6 py-16 text-center text-slate-500">No payment records match these filters.</p>@endforelse
    </div>
</section>
<div class="mt-8">{{ $purchases->links() }}</div>
</div>
@endsection
