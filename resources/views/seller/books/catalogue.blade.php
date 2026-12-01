@extends('layouts.portal')
@section('title', 'Your Catalogue · Biaki Book Store')
@section('content')
<div data-seller-live-region>
<div class="mb-8 flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">Seller studio</p><h1 class="page-title mt-2">Your catalogue</h1><p class="page-subtitle">See stock, copies sold and payments collected for each book.</p></div><button class="btn-primary" type="button" data-add-book-open aria-haspopup="dialog" aria-controls="add-book-dialog">+ Add book</button></div>
<form method="GET" action="{{ route('seller.catalogue') }}" class="card mb-5 p-4 sm:p-5" role="search" aria-label="Search and filter catalogue">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div><label class="form-label" for="catalogue-search">Search books</label><input class="form-input" id="catalogue-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Book title or author…"></div>
        <div><label class="form-label" for="catalogue-status">Publishing status</label><select class="form-input" id="catalogue-status" name="status"><option value="">All statuses</option>@foreach(['approved'=>'Approved','pending'=>'In review','rejected'=>'Rejected'] as $value=>$label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label class="form-label" for="catalogue-format">Book format</label><select class="form-input" id="catalogue-format" name="format"><option value="">All formats</option><option value="physical" @selected($filters['format'] === 'physical')>Physical book</option><option value="pdf" @selected($filters['format'] === 'pdf')>Digital PDF</option></select></div>
        <div><label class="form-label" for="catalogue-stock">Stock availability</label><select class="form-input" id="catalogue-stock" name="stock"><option value="">All stock</option><option value="in_stock" @selected($filters['stock'] === 'in_stock')>In stock · Physical</option><option value="out_of_stock" @selected($filters['stock'] === 'out_of_stock')>Out of stock · Physical</option></select></div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-3"><button class="btn-primary" type="submit">Search & filter</button>@if($hasFilters)<a class="btn-secondary" href="{{ route('seller.catalogue') }}">Clear filters</a>@endif<p class="text-sm text-slate-500 sm:ml-auto">{{ number_format($books->total()) }} {{ $books->total() === 1 ? 'book' : 'books' }}{{ $hasFilters ? ' found' : ' in your catalogue' }}</p></div>
</form>
<p class="mb-4 text-sm text-slate-500">Sold includes paid and pending COD orders. Refunded orders are excluded. Collected includes paid orders only, including GST and delivery charges.</p>
<section class="card overflow-hidden">
    <div class="hidden grid-cols-[minmax(0,1fr)_6rem_5rem_8rem_10rem] gap-4 border-b border-slate-100 bg-slate-50 px-6 py-3 text-xs font-bold uppercase tracking-wider text-slate-500 xl:grid"><span>Book</span><span>Stock</span><span>Sold</span><span>Collected</span><span class="text-right">Actions</span></div>
    <div class="divide-y divide-slate-100">
        @forelse($books as $book)
        <article data-catalogue-book="{{ $book->id }}" class="grid grid-cols-3 gap-4 p-5 xl:grid-cols-[minmax(0,1fr)_6rem_5rem_8rem_10rem] xl:items-center xl:px-6">
            <div class="col-span-3 flex min-w-0 gap-4 xl:col-span-1">
                <div class="grid h-16 w-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-gradient-to-br from-teal-700 to-ink font-bold text-white">@if($book->cover_path)<img class="h-full w-full object-cover" src="{{ Storage::url($book->cover_path) }}" alt="">@else M @endif</div>
                <div class="min-w-0"><h2 class="break-words font-bold text-slate-900"><button type="button" class="text-left hover:text-teal-700" data-seller-book-url="{{ route('seller.books.show', $book) }}" aria-haspopup="dialog" aria-controls="seller-book-dialog">{{ $book->title }}</button></h2><p class="mt-1 text-sm text-slate-500">₹{{ number_format($book->price, 2) }} · {{ $book->isPhysical() ? 'Physical' : 'PDF' }}</p><span class="status-pill mt-2 {{ $book->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($book->status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">{{ ucfirst($book->status) }}</span></div>
            </div>
            <div><p class="mb-1 text-xs text-slate-500 xl:hidden">Stock</p>@if($book->isPhysical())<p class="text-sm font-bold {{ $book->stock > 0 ? 'text-slate-800' : 'text-rose-700' }}">{{ number_format((int) $book->stock) }} {{ (int) $book->stock === 1 ? 'copy' : 'copies' }}</p><p class="mt-1 text-xs {{ $book->stock > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $book->stock > 0 ? 'In stock' : 'Out of stock' }}</p>@else<p class="text-sm text-slate-500">Digital PDF</p><p class="mt-1 text-xs text-slate-400">No stock limit</p>@endif</div>
            <div><p class="mb-1 text-xs text-slate-500 xl:hidden">Sold</p><p data-catalogue-sold class="font-bold text-slate-900">{{ number_format($book->sold_count) }}</p><p class="mt-1 text-xs text-slate-400">{{ $book->purchases_count }} orders</p></div>
            <div><p class="mb-1 text-xs text-slate-500 xl:hidden">Collected</p><p data-catalogue-collected class="break-words font-bold text-emerald-700">₹{{ number_format($book->collected_amount ?? 0, 2) }}</p><p data-catalogue-paid class="mt-1 text-xs text-slate-400">{{ $book->paid_count }} paid</p></div>
            <div class="col-span-3 flex items-center gap-2 xl:col-span-1 xl:justify-end">
                <button type="button" class="btn-primary gap-2 whitespace-nowrap" data-seller-book-url="{{ route('seller.books.show', $book) }}" aria-haspopup="dialog" aria-controls="seller-book-dialog" aria-label="View details for {{ $book->title }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3v18h18M7 14v3m5-7v7m5-12v12"/></svg>Details</button>
                <a class="btn-secondary px-3" href="{{ route('seller.books.edit', $book) }}" aria-label="Edit {{ $book->title }}" title="Edit book"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m15 5 4 4M4 20l4-1L20 7a3 3 0 0 0-4-4L4 15z"/></svg></a>
            </div>
        </article>
        @empty<div class="px-6 py-16 text-center">@if($hasFilters)<h2 class="text-xl font-bold">No matching books</h2><p class="mt-2 text-slate-500">Try another title or author, or change your filters. Stock filters apply to physical books only.</p><a class="btn-secondary mt-6" href="{{ route('seller.catalogue') }}">Clear filters</a>@else<h2 class="text-xl font-bold">Your catalogue is empty</h2><p class="mt-2 text-slate-500">Add your first book to begin publishing.</p><button class="btn-primary mt-6" type="button" data-add-book-open aria-haspopup="dialog" aria-controls="add-book-dialog">Add book</button>@endif</div>@endforelse
    </div>
</section>
<div class="mt-8">{{ $books->links() }}</div>
</div>
@include('seller.books.dialog')
<dialog id="add-book-dialog" data-add-book-dialog @if($errors->any() || request()->boolean('add')) data-auto-open @endif aria-labelledby="add-book-title" class="m-auto max-h-[92dvh] w-[calc(100%-1rem)] max-w-3xl overflow-y-auto rounded-3xl border-0 bg-paper p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 sm:w-[calc(100%-3rem)]">
    <div class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-7"><div><h2 id="add-book-title" class="text-lg font-bold">Add a new book</h2><p class="mt-1 text-sm text-slate-500">Choose Digital PDF or Physical book.</p></div><form method="dialog"><button class="btn-secondary" data-add-book-close aria-label="Close add book" autofocus>Close ✕</button></form></div>
    <div class="p-4 sm:p-6">
        @if($errors->any())<div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><p class="font-bold">Please check your book details.</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><p class="mt-2">If you selected files, please select them again.</p></div>@endif
        @include('seller.books.fields', ['book' => new \App\Models\Book, 'inDialog' => true])
    </div>
</dialog>
@endsection
