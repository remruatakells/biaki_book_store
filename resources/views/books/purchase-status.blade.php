@php
    $paid = $existingPurchase->status === 'paid';
    $refunded = $existingPurchase->status === 'refunded';
    $cancelled = $existingPurchase->status === 'cancelled';
    $orderUrl = route('library', ['type' => $book->isPhysical() ? 'physical' : 'pdf', 'order' => $existingPurchase->id]).'#library-order-'.$existingPurchase->id;
@endphp
@if($book->isPhysical())
@php
    $label = match (true) {
        $cancelled => 'Cancelled',
        $refunded => 'Refunded',
        $existingPurchase->hasPendingCancellation() => 'Cancellation requested',
        default => ['pending'=>'Order placed','processing'=>'Processing','packed'=>'Packed','shipped'=>'Shipped','delivered'=>'Delivered'][$existingPurchase->delivery_status] ?? 'Order placed',
    };
    $color = $cancelled || $refunded ? 'bg-slate-100 text-slate-600' : ($existingPurchase->hasPendingCancellation() ? 'bg-amber-50 text-amber-800' : 'bg-teal-50 text-teal-800');
@endphp
<section aria-label="Your latest order" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5">
    <div><p class="text-xs text-slate-500">Your latest order</p><span class="status-pill mt-1 {{ $color }}">{{ $label }}</span></div>
    <a class="btn-secondary text-sm" href="{{ $orderUrl }}">View order →</a>
</section>
@else
<section aria-label="Your purchase" class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-center justify-between gap-3"><span class="status-pill {{ $refunded ? 'bg-slate-100 text-slate-600' : ($paid ? 'bg-teal-50 text-teal-800' : 'bg-amber-50 text-amber-800') }}">{{ $refunded ? 'Refunded' : ($paid ? 'Already in your library' : 'Payment pending') }}</span><a class="text-xs font-semibold text-teal-700 hover:underline" href="{{ $orderUrl }}">View in My Library →</a></div>
    @if($paid)
    <div class="mt-3 grid gap-2 sm:grid-cols-2"><a class="btn-primary" href="{{ route('purchases.open', $existingPurchase) }}" target="_blank" rel="noopener" aria-label="Open PDF: {{ $book->title }} (new tab)">Open PDF ↗</a><a class="btn-secondary" href="{{ route('purchases.download', $existingPurchase) }}">Download PDF</a></div>
    @elseif(! $refunded)<p class="mt-3 text-sm text-slate-600">Complete your existing order below.</p>@endif
</section>
@endif
