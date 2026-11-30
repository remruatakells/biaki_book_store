<dialog id="checkout-dialog" data-checkout-dialog @if($errors->any()) data-auto-open @endif aria-labelledby="checkout-title" class="m-auto max-h-[92dvh] w-[calc(100%-1rem)] max-w-3xl overflow-y-auto rounded-3xl border-0 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 sm:w-[calc(100%-3rem)]">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-100 bg-white px-4 py-3 sm:px-6"><div><h2 id="checkout-title" class="text-lg font-bold">Place your order</h2><p class="mt-1 line-clamp-1 text-xs text-slate-500">{{ $book->title }}</p></div><form method="dialog"><button class="btn-secondary" aria-label="Close checkout" autofocus>Close ✕</button></form></div>
    <form data-demo-checkout data-unit-cents="{{ (int) round((float) $book->price * 100) }}" data-gst-basis="{{ (int) round((float) $book->gst_rate * 100) }}" data-delivery-cents="{{ $book->isPhysical() ? (int) round((float) $book->shipping_fee * 100) : 0 }}" method="POST" action="{{ route('purchases.store', $book) }}">
        @csrf<input type="hidden" name="quoted_total" value="{{ $pricing['amount'] }}">
        <div class="p-4 sm:p-6">
            @if($errors->any())<div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><p class="font-bold">Please check your order details.</p><ul class="mt-2 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="grid gap-5 {{ $book->isPhysical() ? 'md:grid-cols-2' : '' }}">
                @if($book->isPhysical())
                <div class="space-y-4">
                    <section class="space-y-3"><h3 class="text-sm font-bold text-slate-900">Delivery details</h3>
                        <div><label class="form-label" for="checkout-name">Recipient name</label><input id="checkout-name" class="form-input" name="shipping_name" value="{{ old('shipping_name', auth()->user()->name) }}" maxlength="255" autocomplete="shipping name" required></div>
                        <div><label class="form-label" for="checkout-phone">Phone number</label><input id="checkout-phone" class="form-input" type="tel" name="shipping_phone" value="{{ old('shipping_phone') }}" maxlength="30" autocomplete="shipping tel" required></div>
                        <div><label class="form-label" for="checkout-address">Delivery address</label><textarea id="checkout-address" class="form-input" name="shipping_address" rows="2" maxlength="2000" autocomplete="shipping street-address" required>{{ old('shipping_address') }}</textarea></div>
                    </section>
                    <div><label class="form-label" for="purchase-quantity">Quantity</label><div class="flex items-center gap-3"><input class="form-input w-24" id="purchase-quantity" type="number" name="quantity" min="1" max="{{ max(1, min(999, (int) $book->stock)) }}" step="1" value="{{ old('quantity', 1) }}" required aria-describedby="quantity-help"><p id="quantity-help" class="text-xs text-slate-500">{{ number_format((int) $book->stock) }} copies available · Up to 999 per order</p></div></div>
                </div>
                @endif
                <div class="space-y-4">
                    <fieldset class="rounded-xl border border-slate-200 p-4"><legend class="px-1 text-sm font-bold text-slate-900">Payment option</legend>
                        <label class="flex items-start gap-3 text-sm"><input class="mt-1" type="radio" name="payment_method" value="prepaid" @checked($selectedMethod === 'prepaid') required><span><b>Prepaid payment</b><span class="mt-1 block text-xs leading-5 text-slate-500">Demo payment · Completes in about 3 seconds.{{ $book->isPhysical() ? ' Free delivery.' : '' }}</span></span></label>
                        @if($book->isPhysical())<label class="mt-4 flex items-start gap-3 text-sm"><input class="mt-1" type="radio" name="payment_method" value="cod" @checked($selectedMethod === 'cod')><span><b>Cash on delivery (COD)</b><span class="mt-1 block text-xs leading-5 text-slate-500">Pay ₹<span data-cod-total>{{ number_format($codPricing['amount'], 2) }}</span> on delivery, including delivery charge.</span></span></label>@endif
                    </fieldset>
                    <div class="rounded-xl bg-slate-50 p-4">@include('books.checkout-pricing')</div>
                    <p class="text-xs leading-5 text-slate-400">Demo checkout only. No real money is charged.</p>
                </div>
            </div>
        </div>
        <div class="sticky bottom-0 flex items-center justify-end gap-3 border-t border-slate-100 bg-white px-4 py-3 sm:px-6"><button data-checkout-cancel class="btn-secondary" type="button">Cancel</button><button class="btn-primary" type="submit" @disabled($book->isPhysical() && $book->stock < 1)>Review order →</button></div>
    </form>
</dialog>
