<div data-seller-order-detail="{{ $purchase->id }}">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3"><div><p class="eyebrow">Order #{{ $purchase->id }}</p><h2 class="mt-2 break-words text-2xl font-bold text-slate-900">{{ $purchase->book->title }}</h2><p class="mt-2 text-sm text-slate-500">Qty {{ $purchase->quantity }} · {{ $purchase->created_at->format('d M Y, h:i A') }}</p></div><div class="text-right"><p class="text-2xl font-bold">₹{{ number_format($purchase->amount,2) }}</p><p class="mt-1 text-sm capitalize text-slate-500">{{ $purchase->payment_method === 'cod' ? 'COD' : 'Prepaid' }} · {{ ucfirst($purchase->status) }}</p></div></div>
    <div class="grid items-start gap-5 lg:grid-cols-2">
        <div class="min-w-0 space-y-4">
            <section class="card p-5 text-sm text-slate-600"><h3 class="font-bold text-slate-900">Buyer & delivery</h3><p class="mt-3">{{ $purchase->user->name }}</p><p class="mt-1 break-all">{{ $purchase->user->email }}</p><div class="mt-4 border-t border-slate-100 pt-4"><p class="font-semibold">{{ $purchase->shipping_name }} · {{ $purchase->shipping_phone }}</p><p class="mt-2 whitespace-pre-line break-words">{{ $purchase->shipping_address }}</p></div></section>
            <section class="card p-5 text-sm"><h3 class="font-bold text-slate-900">Delivery progress</h3><p class="mt-3 font-semibold capitalize text-teal-800">{{ str_replace('_',' ',$purchase->delivery_status) }}</p>@if($purchase->tracking_number)<p class="mt-3 text-xs text-slate-500">Tracking number</p><p class="mt-1 break-all font-mono text-xs text-slate-700">{{ $purchase->tracking_number }}</p>@endif</section>
            @if($purchase->subtotal !== null)<details class="card text-sm"><summary class="cursor-pointer p-5 font-semibold text-slate-700">Price breakdown</summary><div class="px-5 pb-5">@include('books.price-breakdown', ['priceDetails' => $purchase->only(['quantity','subtotal','gst_rate','gst_amount','shipping_fee','amount','seller_gstin'])])</div></details>@endif
        </div>
        <div class="min-w-0">
            @include('orders.cancellation-seller')
            @if($purchase->canFulfill())
            <form class="card space-y-3 p-5" method="POST" action="{{ route('seller.orders.delivery', $purchase) }}">@csrf @method('PATCH')<h3 class="text-sm font-bold">Update delivery</h3><label class="sr-only" for="order-delivery-{{ $purchase->id }}">Delivery status</label><select class="form-input" id="order-delivery-{{ $purchase->id }}" name="delivery_status" required>@foreach(['processing'=>'Processing','packed'=>'Packed','shipped'=>'Shipped','delivered'=>'Delivered'] as $key=>$label)<option value="{{ $key }}" @selected($purchase->delivery_status === $key) @disabled($purchase->delivery_status === 'delivered' && $key !== 'delivered')>{{ $label }}</option>@endforeach</select><button class="btn-primary w-full" type="submit">Save delivery update</button></form>
            @elseif(! $purchase->hasPendingCancellation())<p class="rounded-xl bg-slate-100 p-4 text-sm text-slate-600">{{ in_array($purchase->status, ['cancelled','refunded'], true) ? 'This order is closed.' : 'Confirm prepaid payment before processing delivery.' }}</p>@endif
            @if($purchase->status === 'pending' && $purchase->delivery_status !== 'cancelled' && ! $purchase->hasPendingCancellation())
                @if($purchase->payment_method !== 'cod' || $purchase->delivery_status === 'delivered')
                <form class="card mt-4 space-y-3 p-5" method="POST" action="{{ route('seller.payments.confirm', $purchase) }}">@csrf @method('PATCH')<p class="text-xs text-slate-500">Confirm only after receiving the money.</p><button class="btn-primary w-full">{{ $purchase->payment_method === 'cod' ? 'Confirm cash collected' : 'Confirm payment received' }}</button></form>
                @else<p class="mt-4 text-sm text-slate-500">Cash collection can be confirmed after delivery.</p>@endif
            @endif
        </div>
    </div>
</div>
