    @php
        $physical = $purchase->book->isPhysical();
        $refunded = $purchase->status === 'refunded';
        $cancelled = $purchase->status === 'cancelled';
        $statusColor = match (true) {
            $cancelled => 'bg-slate-100 text-slate-600',
            $refunded => 'bg-rose-50 text-rose-700',
            $purchase->hasPendingCancellation() || (! $physical && $purchase->status === 'pending') => 'bg-amber-50 text-amber-800',
            default => 'bg-teal-50 text-teal-800',
        };
        $steps = ['pending'=>'Placed', 'processing'=>'Processing', 'packed'=>'Packed', 'shipped'=>'Shipped', 'delivered'=>'Delivered'];
        $position = array_search($purchase->delivery_status, array_keys($steps), true);
        $deliveryLabel = $steps[$purchase->delivery_status] ?? 'Order placed';
        $statusLabel = $cancelled ? 'Cancelled' : ($refunded ? 'Refunded' : ($purchase->hasPendingCancellation() ? 'Cancellation requested' : ($physical ? $deliveryLabel : ($purchase->status === 'paid' ? 'Ready to read' : 'Payment pending'))));
    @endphp
    <article data-library-order-row="{{ $purchase->id }}" class="card flex flex-wrap items-center gap-4 p-4 transition hover:border-teal-200 sm:p-5 xl:flex-nowrap">
        @if($purchase->book->cover_path)
        <img class="h-16 w-12 shrink-0 rounded-md bg-slate-100 object-cover" src="{{ Storage::url($purchase->book->cover_path) }}" alt="" loading="lazy">
        @else
        <div class="grid h-16 w-12 shrink-0 place-items-center rounded-md bg-gradient-to-br from-teal-700 to-ink text-lg font-bold text-white" aria-hidden="true">M</div>
        @endif
        <div class="min-w-0 flex-1 basis-48">
            <h2 class="break-words font-bold leading-snug text-slate-900">{{ $purchase->book->title }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ $physical ? 'Physical book' : 'PDF' }} · Qty {{ $purchase->quantity }} · Order #{{ $purchase->id }} · {{ $purchase->created_at->format('d M Y') }}</p>
        </div>
        <div class="flex w-full flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 xl:w-auto xl:flex-nowrap xl:justify-end xl:border-0 xl:pt-0">
            <span class="status-pill {{ $statusColor }}">{{ $statusLabel }}</span>
            <span class="text-sm font-bold text-slate-900 sm:min-w-20 sm:text-right">₹{{ number_format($purchase->amount, 2) }}</span>
            <div class="flex items-center gap-2">
                @if(! $physical && $purchase->status === 'paid')
                <a data-library-open class="btn-primary gap-2 whitespace-nowrap" href="{{ route('purchases.open', $purchase) }}" target="_blank" rel="noopener" aria-label="Open PDF: {{ $purchase->book->title }} (new tab)">@include('layouts.sidebar-icon', ['icon'=>'books']) Open PDF ↗</a>
                @elseif(! $physical && $purchase->status === 'pending')
                <a class="btn-primary whitespace-nowrap" href="{{ route('books.show', $purchase->book) }}">Complete payment</a>
                @endif
                <button type="button" class="btn-secondary gap-2 {{ ! $physical && ! $refunded && ! $cancelled ? 'px-3' : '' }}" data-library-details="library-order-{{ $purchase->id }}" aria-haspopup="dialog" aria-controls="library-order-{{ $purchase->id }}" aria-label="View details for {{ $purchase->book->title }}, order {{ $purchase->id }}" title="View order details"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10v1"/></svg><span class="{{ ! $physical && ! $refunded && ! $cancelled ? 'sr-only' : '' }}">Details</span></button>
            </div>
        </div>
    </article>

    <dialog id="library-order-{{ $purchase->id }}" data-library-dialog data-order-id="{{ $purchase->id }}" @if($errors->any() && (string) old('cancellation_purchase_id') === (string) $purchase->id) data-reopen @endif aria-labelledby="library-title-{{ $purchase->id }}" class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-3xl border-0 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-4 sm:px-6">
            <p class="text-sm font-semibold text-slate-500">{{ $physical ? 'Delivery & order details' : 'Purchase details' }}</p>
            <form method="dialog"><button class="btn-secondary" aria-label="Close order details" autofocus>Close ✕</button></form>
        </div>
        <div class="p-5 sm:p-6">
            <p data-library-feedback role="status" aria-live="polite" tabindex="-1" class="mb-4 rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900" hidden></p>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">{{ $physical ? 'Physical book' : 'Digital PDF' }}</p>
            <h2 id="library-title-{{ $purchase->id }}" class="mt-2 break-words text-2xl font-bold text-slate-900">{{ $purchase->book->title }}</h2>
            @if($purchase->book->author)<p class="mt-2 text-sm text-slate-500">By {{ $purchase->book->author }}</p>@endif
            <p class="mt-2 text-xs text-slate-400">Order #{{ $purchase->id }} · Qty {{ $purchase->quantity }} · {{ $purchase->created_at->format('d M Y, h:i A') }}</p>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3"><span class="status-pill {{ $statusColor }}">{{ $statusLabel }}</span><span class="text-xl font-bold">₹{{ number_format($purchase->amount, 2) }}</span></div>
            @if($physical && ! $refunded && ! $cancelled)
            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                <ol class="grid grid-cols-5 gap-1" aria-label="Delivery progress">
                    @foreach($steps as $step=>$label)
                    <li class="min-w-0 text-center" @if($purchase->delivery_status === $step) aria-current="step" @endif>
                        <span aria-hidden="true" class="block h-1.5 rounded-full {{ $position !== false && $loop->index <= $position ? 'bg-teal-600' : 'bg-slate-200' }}"></span>
                        <span class="mt-2 block break-words text-[10px] leading-tight sm:text-xs {{ $purchase->delivery_status === $step ? 'font-bold text-teal-800' : 'text-slate-500' }}">{{ $label }}</span>
                    </li>
                    @endforeach
                </ol>
                @if($purchase->tracking_number)
                <div class="mt-4 border-t border-slate-200 pt-3"><p class="text-xs text-slate-500">Tracking number</p><p class="mt-1 break-all font-mono text-xs font-semibold text-slate-800 sm:text-sm">{{ $purchase->tracking_number }}</p></div>
                @endif
            </div>
            @elseif(! $physical && $purchase->status === 'paid')
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <a class="btn-primary gap-2" href="{{ route('purchases.open', $purchase) }}" target="_blank" rel="noopener" aria-label="Open PDF: {{ $purchase->book->title }} (new tab)">Open PDF ↗</a>
                <a class="btn-secondary gap-2" href="{{ route('purchases.download', $purchase) }}"><span aria-hidden="true">↓</span> Download PDF</a>
            </div>
            @elseif(! $physical && ! $refunded && ! $cancelled)
            <p class="mt-4 text-sm text-amber-800">Your PDF unlocks after payment.</p>
            <a class="btn-secondary mt-3 w-full" href="{{ route('books.show', $purchase->book) }}">Complete payment →</a>
            @endif

            <p class="mt-4 text-sm {{ $purchase->status === 'pending' ? 'text-amber-800' : 'text-slate-500' }}">
                @if($cancelled)Order cancelled. No payment collected.
                @elseif($refunded)Payment refunded.
                @elseif($purchase->status === 'pending'){{ $purchase->payment_method === 'cod' ? 'Payment due on delivery' : 'Payment pending' }} · ₹{{ number_format($purchase->amount, 2) }}
                @else Paid · {{ $purchase->payment_method === 'cod' ? 'Cash on delivery' : 'Prepaid payment' }}
                @endif
            </p>

            @if($purchase->subtotal !== null)<details class="mt-4 rounded-xl border border-slate-200 bg-slate-50 text-sm"><summary class="cursor-pointer px-4 py-3 font-semibold text-slate-600">Price breakdown</summary><div class="px-4 pb-4">@include('books.price-breakdown', ['priceDetails' => $purchase->only(['quantity', 'subtotal', 'gst_rate', 'gst_amount', 'shipping_fee', 'amount', 'seller_gstin'])])</div></details>@endif
            @if($physical)
            @include('orders.cancellation-buyer')
            <section class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-600" aria-label="Delivery address">
                <h3 class="font-bold text-slate-800">Delivery address</h3>
                <p class="mt-2">{{ $purchase->shipping_name }} · {{ $purchase->shipping_phone }}</p>
                <p class="mt-1 whitespace-pre-line break-words">{{ $purchase->shipping_address }}</p>
            </section>
            @endif
            <a class="mt-5 inline-block text-sm font-semibold text-teal-700 hover:underline" href="{{ route('books.show', $purchase->book) }}">View book →</a>
        </div>
    </dialog>
