@if($purchase->cancellation_status)
<section class="mt-4 rounded-xl border {{ $purchase->cancellation_status === 'pending' ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-slate-50' }} p-4 text-sm" aria-label="Cancellation request status">
    <h3 class="font-bold text-slate-900">Cancellation{{ $purchase->status === 'paid' || $purchase->status === 'refunded' ? ' & refund' : '' }} request · {{ ucfirst($purchase->cancellation_status) }}</h3>
    <p class="mt-2 whitespace-pre-line break-words text-slate-600">{{ $purchase->cancellation_reason }}</p>
    @if($purchase->cancellation_requested_at)<p class="mt-2 text-xs text-slate-500">Requested {{ $purchase->cancellation_requested_at->format('d M Y, h:i A') }}</p>@endif
    @if($purchase->cancellation_status === 'pending')<p class="mt-2 text-amber-800">Awaiting seller review. Delivery is paused.</p>@endif
    @if($purchase->cancellation_response)<p class="mt-3 whitespace-pre-line break-words text-slate-700"><b>Seller response:</b> {{ $purchase->cancellation_response }}</p>@endif
    @if($purchase->cancellation_reviewed_at)<p class="mt-2 text-xs text-slate-500">Reviewed {{ $purchase->cancellation_reviewed_at->format('d M Y, h:i A') }}</p>@endif
    @if($purchase->cancellation_status === 'approved')<p class="mt-2 text-slate-700">{{ $purchase->status === 'refunded' ? 'Order cancelled and payment marked refunded.' : 'Order cancelled. No payment was collected.' }}</p>@endif
</section>
@endif
