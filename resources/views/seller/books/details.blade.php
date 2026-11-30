<div data-seller-book-summary data-book-id="{{ $book->id }}" data-sold="{{ number_format($book->sold_count) }}" data-collected="₹{{ number_format($book->collected_amount ?? 0, 2) }}" data-paid="{{ $book->paid_count }} paid">
<div class="mb-7 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0"><p class="eyebrow">Book performance</p><h1 class="page-title mt-2 break-words">{{ $book->title }}</h1><p class="page-subtitle">{{ $book->author ?: 'Independent author' }} · {{ $book->category?->name ?: 'Uncategorised' }}</p></div>
    <a class="btn-secondary" href="{{ route('seller.books.edit', $book) }}">Edit book</a>
</div>
<div class="mb-6 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
    <span class="font-semibold text-slate-900">{{ $book->isPhysical() ? 'Physical book' : 'Digital PDF' }}</span><span>Price: ₹{{ number_format($book->price, 2) }}</span><span>Status: {{ ucfirst($book->status) }}</span>
    @if($book->isPhysical())<span class="{{ $book->stock > 0 ? 'text-teal-700' : 'text-rose-700' }}">Stock: {{ number_format((int) $book->stock) }} {{ (int) $book->stock === 1 ? 'copy' : 'copies' }}{{ $book->stock > 0 ? '' : ' · Out of stock' }}</span>@else<span>No stock limit</span>@endif
</div>
<section aria-label="Sales and collections" class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="card p-5"><p class="text-sm text-slate-500">Copies sold</p><p class="mt-3 text-3xl font-bold">{{ number_format($book->sold_count) }}</p><p class="mt-2 text-xs text-slate-400">Paid + pending COD orders</p></div>
    <div class="card p-5"><p class="text-sm text-slate-500">Payment collected</p><p class="mt-3 break-words text-2xl font-bold text-emerald-700">₹{{ number_format($book->collected_amount ?? 0, 2) }}</p><p class="mt-2 text-xs text-slate-400">{{ $book->paid_count }} paid orders</p></div>
    <div class="card p-5"><p class="text-sm text-slate-500">Awaiting payment</p><p class="mt-3 break-words text-2xl font-bold text-amber-700">₹{{ number_format($book->pending_amount ?? 0, 2) }}</p><p class="mt-2 text-xs text-slate-400">{{ $book->pending_count }} pending orders</p></div>
    <div class="card p-5"><p class="text-sm text-slate-500">Refunded</p><p class="mt-3 break-words text-2xl font-bold text-rose-700">₹{{ number_format($book->refunded_amount ?? 0, 2) }}</p><p class="mt-2 text-xs text-slate-400">{{ $book->refunded_count }} refunded orders</p></div>
</section>
<p class="mb-7 text-xs leading-6 text-slate-500">Sold counts ordered copies and excludes pending prepaid and refunded orders. Collected is the current paid total, including GST and delivery charges; refunded amounts appear separately.</p>
<section class="card overflow-hidden">
    <div class="border-b border-slate-100 p-5 sm:px-6"><h2 class="text-lg font-bold">Orders for this book</h2><p class="mt-1 text-sm text-slate-500">{{ $purchases->total() }} orders · Open an order to see buyer, payment and delivery details.</p></div>
    <div class="divide-y divide-slate-100">
        @forelse($purchases as $purchase)
        <details data-order-id="{{ $purchase->id }}">
            <summary class="cursor-pointer px-5 py-5 hover:bg-slate-50 sm:px-6">
                <span class="ml-1 inline-flex flex-wrap items-center gap-x-4 gap-y-2 align-middle">
                    <span class="font-bold text-slate-900">#{{ $purchase->id }} · {{ $purchase->user->name }}</span>
                    <span class="text-sm text-slate-500">{{ $purchase->created_at->format('d M Y') }} · Qty {{ $purchase->quantity }} · {{ $purchase->payment_method === 'cod' ? 'COD' : 'Prepaid' }}</span>
                    <span class="font-bold">₹{{ number_format($purchase->amount, 2) }}</span>
                    <span class="status-pill {{ $purchase->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($purchase->status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700') }}">{{ ucfirst($purchase->status) }}</span>@if($purchase->hasPendingCancellation())<span class="status-pill bg-amber-50 text-amber-800">Cancellation requested</span>@endif
                    @if($book->isPhysical())<span class="text-sm capitalize text-slate-500">{{ str_replace('_', ' ', $purchase->delivery_status) }}</span>@endif
                </span>
            </summary>
            <div class="grid gap-5 border-t border-slate-100 bg-slate-50/50 p-5 sm:px-6 lg:grid-cols-2">
                <div class="min-w-0 space-y-4 text-sm text-slate-600">
                    <div><h3 class="font-bold text-slate-900">Buyer details</h3><p class="mt-2">{{ $purchase->user->name }}</p><p class="mt-1 break-all">{{ $purchase->user->email }}</p><p class="mt-1 text-xs text-slate-400">Ordered {{ $purchase->created_at->format('d M Y, h:i A') }}</p></div>
                    @if($book->isPhysical())
                    <div><h3 class="font-bold text-slate-900">Delivery address</h3><p class="mt-2">{{ $purchase->shipping_name }} · {{ $purchase->shipping_phone }}</p><p class="mt-1 whitespace-pre-line break-words">{{ $purchase->shipping_address }}</p></div>
                    @if($purchase->tracking_number)<div><h3 class="font-bold text-slate-900">Tracking number</h3><p class="mt-2 break-all font-mono text-xs">{{ $purchase->tracking_number }}</p></div>@endif
                    @endif
                    @include('orders.cancellation-seller')
                    @if($purchase->status === 'pending' && $purchase->delivery_status !== 'cancelled' && ! $purchase->hasPendingCancellation())
                        @if($purchase->payment_method !== 'cod' || $purchase->delivery_status === 'delivered')
                        <form method="POST" action="{{ route('seller.payments.confirm', $purchase) }}">@csrf @method('PATCH')<p class="mb-2 text-xs text-slate-500">Confirm only after receiving the money.</p><button class="btn-primary">{{ $purchase->payment_method === 'cod' ? 'Confirm cash collected' : 'Confirm payment received' }}</button></form>
                        @else<p class="text-amber-800">Cash collection can be confirmed after delivery.</p>@endif
                    @endif
                </div>
                <div class="min-w-0 space-y-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <h3 class="mb-3 text-sm font-bold">Payment details · {{ $purchase->payment_method === 'cod' ? 'Cash on delivery' : 'Prepaid' }}</h3>
                        @if($purchase->subtotal !== null)
                            @include('books.price-breakdown', ['priceDetails' => $purchase->only(['quantity', 'subtotal', 'gst_rate', 'gst_amount', 'shipping_fee', 'amount', 'seller_gstin'])])
                        @else<p class="text-sm text-slate-600">Order total: <b>₹{{ number_format($purchase->amount, 2) }}</b></p>@endif
                    </div>
                    @if($book->isPhysical() && $purchase->canFulfill())
                    <form class="space-y-3" method="POST" action="{{ route('seller.orders.delivery', $purchase) }}">
                        @csrf @method('PATCH')
                        <label class="form-label" for="delivery-{{ $purchase->id }}">Update delivery</label>
                        <select class="form-input" id="delivery-{{ $purchase->id }}" name="delivery_status" required>
                            @foreach(['processing'=>'Processing','packed'=>'Packed','shipped'=>'Shipped','delivered'=>'Delivered'] as $key=>$label)<option value="{{ $key }}" @selected($purchase->delivery_status === $key) @disabled($purchase->delivery_status === 'delivered' && $key !== 'delivered')>{{ $label }}</option>@endforeach
                        </select>
                        <button class="btn-secondary" type="submit">Save delivery update</button>
                    </form>
                    @endif
                </div>
            </div>
        </details>
        @empty<div class="px-6 py-16 text-center"><h3 class="font-bold text-slate-800">No orders for this book yet</h3><p class="mt-2 text-sm text-slate-500">Buyer orders and payment collections will appear here.</p></div>@endforelse
    </div>
</section>
<div class="mt-8">{{ $purchases->links() }}</div>
</div>
