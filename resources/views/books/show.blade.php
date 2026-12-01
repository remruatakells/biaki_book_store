@extends('layouts.app')
@section('title', $book->title.' · Biaki Book Store')
@section('content')
@php
    $selectedMethod = old('payment_method') === 'cod' && $book->isPhysical() ? 'cod' : 'prepaid';
    $selectedQuantity = $book->isPhysical() ? (filter_var(old('quantity', 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]) ?: 1) : 1;
    $pricing = $book->pricing($selectedMethod, $selectedQuantity);
    $prepaidPricing = $book->pricing('prepaid', $selectedQuantity);
    $codPricing = $book->pricing('cod', $selectedQuantity);
@endphp
<div class="mb-3"><a class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700 hover:underline" href="{{ route('books.index') }}">← Back to books</a></div>
<article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="grid lg:grid-cols-[.9fr_1.1fr]"><div class="border-b border-slate-100 bg-slate-50 p-2 sm:p-3 lg:border-b-0 lg:border-r"><div class="lg:sticky lg:top-8">@include('books.cover', ['large' => true, 'openable' => true])</div></div><div class="flex flex-col p-4 sm:p-5"><div><div class="flex flex-wrap items-center gap-2"><span class="status-pill {{ $book->isPhysical() ? 'bg-amber-50 text-amber-700' : 'bg-teal-50 text-teal-700' }}">{{ $book->isPhysical() ? 'Physical book' : 'Digital PDF' }}</span>@if($book->category)<span class="status-pill bg-slate-100 text-slate-600">{{ $book->category->name }}</span>@endif</div><h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $book->title }}</h1><p class="mt-2 text-sm leading-6 text-slate-500">By <span class="font-semibold text-slate-700">{{ $book->author ?: 'Independent author' }}</span> · Published by {{ $book->seller->name }}</p></div><div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4"><div class="flex items-center justify-between"><div><p class="text-sm font-medium text-slate-500">{{ $book->isPhysical() ? 'Price per copy' : 'One-time purchase' }}</p><p class="mt-1 text-3xl font-bold text-slate-950">₹{{ number_format($book->price,2) }}</p></div><span class="rounded-xl bg-white px-3 py-2 text-sm font-semibold text-slate-600 shadow-sm">{{ $book->isPhysical() ? ($book->stock > 0 ? $book->stock.' in stock' : 'Out of stock') : 'PDF' }}</span></div>@if($book->isPhysical())<p class="mt-3 text-sm text-slate-500">Free delivery with prepaid payment. Delivery charge applies to COD orders.</p>@endif @auth @if(auth()->user()->role==='buyer')
@if($existingPurchase)
    @include('books.purchase-status')
@endif
@if($showCheckout)
<button data-checkout-open class="btn-primary mt-4 w-full" type="button" aria-haspopup="dialog" aria-controls="checkout-dialog" @disabled($book->isPhysical() && $book->stock < 1)>{{ $book->isPhysical() ? ($book->stock < 1 ? 'Currently out of stock' : ($existingPurchase ? 'Order another copy' : 'Place order →')) : ($existingPurchase ? 'Complete demo payment →' : 'Buy PDF →') }}</button>
@endif
@else<p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">Switch to a buyer account to purchase this book.</p>@endif @else<a class="btn-primary mt-5 w-full" href="{{ route('login') }}">Login to purchase →</a>@endauth</div></div></div></article>
@auth
@if(auth()->user()->role === 'buyer' && $showCheckout)
@include('books.checkout-dialog')
<dialog data-payment-dialog aria-labelledby="payment-title" class="m-auto w-[calc(100%-2rem)] max-w-lg max-h-[90dvh] overflow-y-auto rounded-3xl border-0 bg-white p-6 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 sm:p-8">
    <p class="eyebrow">Review your order</p>
    <h2 id="payment-title" class="mt-2 text-2xl font-bold">Confirm your order</h2>
    <p class="mt-2 text-sm text-slate-500">{{ $book->title }}</p>
    <p class="mt-1 text-xs text-slate-500">Sold by {{ $book->seller->name }} · {{ $book->isPhysical() ? 'Physical book' : 'Digital PDF' }} · Quantity: <span data-confirm-quantity>{{ $selectedQuantity }}</span></p>
    <div class="mt-5 rounded-xl bg-slate-50 p-4">@include('books.checkout-pricing')</div>
    <div class="mt-4 text-sm"><p class="font-bold text-slate-800">Payment method</p><p data-confirm-method class="mt-1 text-slate-600"></p></div>
    @if($book->isPhysical())
    <div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm"><p class="font-bold">Deliver to</p><p data-confirm-name class="mt-2 text-slate-600"></p><p data-confirm-phone class="mt-1 text-slate-600"></p><p data-confirm-address class="mt-1 whitespace-pre-line break-words text-slate-600"></p></div>
    @else<p class="mt-4 text-sm text-slate-500">Your PDF will be ready to open and download in My Library after payment.</p>@endif
    <p data-payment-notice class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">This is a demo payment. No real money is charged.</p>
    <div data-payment-status role="status" aria-live="polite" class="mt-6 flex items-center gap-3">
        <span data-payment-spinner hidden class="h-7 w-7 shrink-0 animate-spin rounded-full border-4 border-teal-100 border-t-teal-700" aria-hidden="true"></span>
        <p data-payment-message class="text-sm font-semibold">Ready to try your sample payment?</p>
    </div>
    <div class="mt-6 flex flex-wrap gap-3">
        <button data-payment-pay data-total="{{ number_format($pricing['amount'], 2) }}" class="btn-primary flex-1" type="button">Pay ₹{{ number_format($pricing['amount'], 2) }} (demo)</button>
        <button data-payment-cancel class="btn-secondary" type="button">Cancel</button>
        <a data-payment-continue hidden class="btn-primary w-full" href="{{ route('library') }}">View my order →</a>
    </div>
</dialog>
<dialog data-payment-success-dialog aria-labelledby="payment-success-title" class="m-auto max-h-[92dvh] w-[calc(100%-1rem)] max-w-xl overflow-y-auto rounded-3xl border-0 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 sm:w-[calc(100%-3rem)]">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-3"><p class="text-sm font-semibold text-slate-600">Payment receipt</p><form method="dialog"><button class="btn-secondary" aria-label="Close payment receipt" autofocus>Close ✕</button></form></div>
    <div data-payment-success-content></div>
</dialog>
@endif
@endauth
@endsection
