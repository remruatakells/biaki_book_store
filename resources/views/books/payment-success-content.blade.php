@php
    $physical = $purchase->book->isPhysical();
    $orderUrl = route('library', ['type' => $physical ? 'physical' : 'pdf', 'order' => $purchase->id]).'#library-order-'.$purchase->id;
@endphp
    <div class="overflow-hidden">
        <div class="border-b border-emerald-100 bg-emerald-50 px-5 py-8 text-center sm:px-8">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true"><svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg></span>
            <p class="mt-5 text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Payment complete</p>
            <h2 id="payment-success-title" class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Payment successful!</h2>
            <p class="mt-3 text-sm leading-6 text-slate-600">{{ $physical ? 'Your order is confirmed. Follow its delivery from My Library.' : 'Your book is ready. Open it now or download your copy.' }}</p>
            <p class="mt-5 text-3xl font-bold text-emerald-800">₹{{ number_format($purchase->amount, 2) }}</p>
            <p class="mt-1 text-xs text-emerald-700">Prepaid · Paid</p>
        </div>
        <div class="space-y-5 p-5 sm:p-8">
            <div><div class="flex flex-wrap items-center justify-between gap-2"><p class="text-xs font-semibold text-slate-500">Order #{{ $purchase->id }}</p><p class="text-xs text-slate-400">{{ $purchase->created_at->format('d M Y, h:i A') }}</p></div><h2 class="mt-3 break-words text-xl font-bold text-slate-900">{{ $purchase->book->title }}</h2><p class="mt-2 text-sm text-slate-500">{{ $physical ? 'Physical book' : 'Digital PDF' }} · Quantity: {{ $purchase->quantity }}</p></div>
            @if($purchase->subtotal !== null)<div class="rounded-xl bg-slate-50 p-4">@include('books.price-breakdown', ['priceDetails' => $purchase->only(['quantity', 'subtotal', 'gst_rate', 'gst_amount', 'shipping_fee', 'amount', 'seller_gstin'])])</div>@endif
            @if($physical)
            <div class="rounded-xl border border-slate-200 p-4 text-sm text-slate-600"><h3 class="font-bold text-slate-900">Deliver to</h3><p class="mt-2">{{ $purchase->shipping_name }} · {{ $purchase->shipping_phone }}</p><p class="mt-1 whitespace-pre-line break-words">{{ $purchase->shipping_address }}</p>@if($purchase->tracking_number)<p class="mt-3 text-xs text-slate-500">Tracking number</p><p class="mt-1 break-all font-mono text-xs">{{ $purchase->tracking_number }}</p>@endif</div>
            <a class="btn-primary w-full" href="{{ $orderUrl }}">View order &amp; tracking →</a>
            @else
            <div class="grid gap-3 sm:grid-cols-2"><a class="btn-primary" href="{{ route('purchases.open', $purchase) }}" target="_blank" rel="noopener" aria-label="Open PDF: {{ $purchase->book->title }} (new tab)">Open PDF ↗</a><a class="btn-secondary" href="{{ route('purchases.download', $purchase) }}">Download PDF</a></div>
            @endif
            <div class="flex flex-wrap justify-center gap-x-6 gap-y-3 text-sm font-semibold"><a class="text-teal-700 hover:underline" href="{{ route('library') }}">My Library</a><a class="text-slate-500 hover:text-teal-700 hover:underline" href="{{ route('books.index') }}">Continue shopping →</a></div>
            <p class="text-center text-xs leading-5 text-slate-400">Demo payment completed. No real money was charged.</p>
        </div>
    </div>
