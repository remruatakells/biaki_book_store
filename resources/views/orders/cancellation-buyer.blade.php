@include('orders.cancellation-status')
@if($purchase->canRequestCancellation())
<details class="mt-5 rounded-xl border border-slate-200 text-sm" @if($errors->any() && (string) old('cancellation_purchase_id') === (string) $purchase->id) open @endif>
    <summary class="cursor-pointer px-4 py-3 font-semibold text-rose-700">{{ $purchase->status === 'paid' ? 'Request cancellation & refund' : 'Request cancellation' }}</summary>
    <form data-buyer-cancellation class="space-y-3 px-4 pb-4" method="POST" action="{{ route('purchases.cancellation', $purchase) }}">
        @csrf<input type="hidden" name="cancellation_purchase_id" value="{{ $purchase->id }}">
        <p class="text-slate-500">Requests cover the full order ({{ $purchase->quantity }} {{ $purchase->quantity === 1 ? 'copy' : 'copies' }}) and are available before delivery only. Your seller reviews this request; submitting it does not immediately cancel or refund your order.</p>
        <label class="form-label" for="cancel-reason-{{ $purchase->id }}">Reason for cancellation</label>
        <textarea class="form-input" id="cancel-reason-{{ $purchase->id }}" name="reason" minlength="5" maxlength="1000" rows="3" required>{{ (string) old('cancellation_purchase_id') === (string) $purchase->id ? old('reason') : '' }}</textarea>
        @if((string) old('cancellation_purchase_id') === (string) $purchase->id)@error('reason')<p class="text-rose-700">{{ $message }}</p>@enderror @endif
        <button class="btn-secondary text-rose-700" type="submit">Send request</button>
    </form>
</details>
@endif
