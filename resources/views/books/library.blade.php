@extends('layouts.portal')

@section('title', 'My Library · Mizo E-Books')

@section('content')
    <div class="mb-8">
        <p class="eyebrow">Buyer portal</p>
        <h1 class="page-title mt-2">My library</h1>
        <p class="page-subtitle">Your digital books and physical-book orders in one place.</p>
    </div>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($purchases as $purchase)
            <article class="data-card flex min-h-64 flex-col">
                <div class="flex items-start justify-between">
                    <div class="grid h-12 w-12 place-items-center rounded-2xl {{ $purchase->book->isPhysical() ? 'bg-amber-50 text-amber-700' : 'bg-teal-50 text-teal-700' }} text-xl font-bold">
                        {{ $purchase->book->isPhysical() ? '▣' : 'M' }}
                    </div>
                    <span class="status-pill {{ $purchase->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($purchase->status) }}</span>
                </div>
                <div class="mt-6">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ $purchase->book->title }}</h2>
                        <span class="text-xs font-semibold text-slate-400">{{ $purchase->book->isPhysical() ? 'PHYSICAL' : 'PDF' }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Purchased {{ $purchase->created_at->format('d M Y') }}</p>
                    @if($purchase->book->isPhysical())
                        @php($deliverySteps = ['pending' => 'Order placed', 'processing' => 'Processing', 'packed' => 'Packed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'])
                        @php($deliveryOrder = array_keys($deliverySteps))
                        @php($currentStep = array_search($purchase->delivery_status, $deliveryOrder, true))
                        <div class="mt-5 rounded-xl bg-slate-50 p-4">
                            <div class="flex items-center justify-between gap-2"><p class="text-sm font-bold text-slate-800">Delivery progress</p><span class="status-pill bg-teal-50 text-teal-700">{{ $deliverySteps[$purchase->delivery_status] ?? 'Order placed' }}</span></div>
                            <ol class="mt-4 grid grid-cols-5 gap-1" aria-label="Delivery progress">
                                @foreach($deliverySteps as $step => $label)
                                    <li class="text-center"><span class="mx-auto block h-2 rounded-full {{ $currentStep !== false && array_search($step, $deliveryOrder, true) <= $currentStep ? 'bg-teal-600' : 'bg-slate-200' }}"></span><span class="mt-2 block text-[10px] leading-tight text-slate-500 sm:text-xs">{{ $label }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                        @if($purchase->tracking_number)
                            <p class="mt-2 text-xs text-slate-500">Tracking number: <strong class="text-slate-700">{{ $purchase->tracking_number }}</strong></p>
                        @endif
                    @endif
                </div>
                <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-5">
                    <span class="font-bold text-slate-900">₹{{ number_format($purchase->amount, 2) }}</span>
                    @if($purchase->status === 'paid' && ! $purchase->book->isPhysical())
                        <a class="btn-primary" href="{{ route('purchases.download', $purchase) }}">Download PDF</a>
                    @elseif($purchase->status === 'paid')
                        <span class="text-sm font-semibold text-teal-700">Order placed</span>
                    @else
                        <span class="text-sm font-semibold text-rose-700">Refunded</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                <h2 class="text-xl font-bold">Your library is waiting</h2>
                <p class="mx-auto mt-2 max-w-md text-slate-500">Find a book you love and it will appear here.</p>
                <a class="btn-primary mt-6" href="{{ route('books.index') }}">Explore books</a>
            </div>
        @endforelse
    </div>
    <div class="mt-8">{{ $purchases->links() }}</div>
@endsection
