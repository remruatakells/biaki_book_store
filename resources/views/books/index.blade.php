@extends('layouts.app')
@section('title', 'Discover books · Biaki Book Store')
@section('content')
<div class="mb-3 flex flex-wrap items-center justify-between gap-4">
    <div><p class="eyebrow">Storefront</p><h1 class="page-title mt-2">Find your next read</h1><p class="page-subtitle">Explore PDF books and physical editions from Mizo authors.</p></div>
    @if(auth()->user()?->role === 'buyer')<a class="btn-secondary gap-2" href="{{ route('library') }}">@include('layouts.sidebar-icon', ['icon'=>'books']) My Library →</a>@endif
</div>
<form class="card mb-3 grid items-end gap-3 p-3 sm:grid-cols-[minmax(0,1fr)_10rem_auto]" method="GET" action="{{ route('books.index') }}" role="search" aria-label="Find books">
    <div><label class="form-label" for="search">Search books</label><input class="form-input" id="search" type="search" name="search" maxlength="100" value="{{ $search }}" placeholder="Book title or author…"></div>
    <div><label class="form-label" for="store-format">Book format</label><select class="form-input" id="store-format" name="format"><option value="">All formats</option><option value="pdf" @selected($formatFilter === 'pdf')>Digital PDF</option><option value="physical" @selected($formatFilter === 'physical')>Physical book</option></select></div>
    <div class="flex flex-wrap gap-2"><button class="btn-primary" type="submit">Search</button>@if($search !== '' || $formatFilter !== '')<a class="btn-secondary" href="{{ route('books.index') }}">Clear filters</a>@endif</div>
</form>
<section aria-labelledby="latest-heading">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3"><h2 id="latest-heading" class="text-lg font-bold text-slate-900">{{ $search !== '' || $formatFilter !== '' ? 'Search results' : 'Latest arrivals' }}</h2><p class="text-sm text-slate-500">{{ number_format($books->total()) }} {{ Str::plural('book', $books->total()) }} to explore</p></div>
    <div class="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4">
        @forelse($books as $book)
        <article class="card group min-w-0 overflow-hidden transition hover:border-teal-300 hover:shadow-md">
            <a class="flex h-full flex-col" href="{{ route('books.show', $book) }}">
                @include('books.cover', ['compact' => true])
                <div class="flex flex-1 flex-col p-3.5 sm:p-4">
                    <h3 class="line-clamp-2 break-words text-sm leading-5 font-bold text-slate-900 group-hover:text-teal-700">{{ $book->title }}</h3><p class="mt-1 truncate text-xs text-slate-500">{{ $book->author ?: 'Independent author' }}</p>
                    <p class="mb-3 mt-2 text-xs {{ $book->isPhysical() && $book->stock < 1 ? 'text-rose-700' : 'text-slate-500' }}">{{ $book->isPhysical() ? ($book->stock > 0 ? number_format($book->stock).' copies available' : 'Out of stock') : 'Read online or download PDF' }}</p>
                    <div class="mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-3"><span class="font-bold text-slate-900">₹{{ number_format($book->price, 2) }}</span><span class="text-sm font-semibold text-teal-700">View book →</span></div>
                </div>
            </a>
        </article>
        @empty<div class="card col-span-full px-6 py-14 text-center"><h3 class="text-lg font-bold">No books found</h3><p class="mt-2 text-sm text-slate-500">Try a different title, author or book format.</p>@if($search !== '' || $formatFilter !== '')<a class="btn-secondary mt-5" href="{{ route('books.index') }}">Clear filters</a>@endif</div>@endforelse
    </div>
    <div class="mt-6">{{ $books->links() }}</div>
</section>
@endsection
