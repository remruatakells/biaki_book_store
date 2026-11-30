@include('orders.cancellation-status')
@if($purchase->hasPendingCancellation())
<form data-cancellation-review class="mt-3 space-y-3 rounded-xl border border-amber-200 bg-white p-4 text-sm" method="POST" action="{{ route('seller.orders.cancellation', $purchase) }}">
    @csrf @method('PATCH')
    <input type="hidden" name="cancellation_purchase_id" value="{{ $purchase->id }}">
    @php($reviewOld = (string) old('cancellation_purchase_id') === (string) $purchase->id)
    <label class="form-label" for="cancel-decision-{{ $purchase->id }}">Review request</label>
    <select class="form-input" id="cancel-decision-{{ $purchase->id }}" name="decision" required><option value="">Choose a decision</option><option value="approved" @selected($reviewOld && old('decision') === 'approved')>Approve cancellation{{ $purchase->status === 'paid' ? ' & refund' : '' }}</option><option value="rejected" @selected($reviewOld && old('decision') === 'rejected')>Reject request</option></select>
    <label class="form-label" for="cancel-response-{{ $purchase->id }}">Message to buyer (required to reject)</label>
    <textarea class="form-input" id="cancel-response-{{ $purchase->id }}" name="response" rows="2" maxlength="1000" @required($reviewOld && old('decision') === 'rejected')>{{ $reviewOld ? old('response') : '' }}</textarea>
    @if($reviewOld)@foreach(['decision','response','shipment_resolved'] as $field)@error($field)<p class="text-rose-700">{{ $message }}</p>@enderror @endforeach @endif
    @if($purchase->delivery_status === 'shipped')
    <label class="flex items-start gap-2 text-slate-600"><input class="mt-1" type="checkbox" name="shipment_resolved" value="1" @checked($reviewOld && old('shipment_resolved'))><span>I have arranged shipment interception or return. Required to approve a shipped order.</span></label>
    <p class="text-xs text-slate-500">Shipped stock is not automatically restored. Update stock after receiving the book back.</p>
    @else<p class="text-xs text-slate-500">Approving returns all {{ $purchase->quantity }} reserved {{ $purchase->quantity === 1 ? 'copy' : 'copies' }} to stock.</p>@endif
    @if($purchase->status === 'paid')<p class="text-xs text-slate-500">This demo marks the full ₹{{ number_format($purchase->amount, 2) }} as refunded when approved.</p>@endif
    <p data-decision-preview class="rounded-lg bg-slate-50 p-3 text-slate-600" data-amount="{{ number_format($purchase->amount, 2) }}" data-paid="{{ $purchase->status === 'paid' ? '1' : '0' }}">Choose a decision to see what happens next.</p>
    <button class="btn-primary" type="submit">Save request decision</button>
</form>
@endif
