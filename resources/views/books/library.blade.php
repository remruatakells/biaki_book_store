@extends('layouts.portal')
@section('title', 'My Library · Biaki Book Store')
@section('content')
<div class="mb-7 flex flex-wrap items-center justify-between gap-4">
    <div><p class="eyebrow">Buyer library</p><h1 class="page-title mt-2">My library</h1><p class="page-subtitle">Open your books, manage purchases and follow deliveries.</p></div>
    <a class="btn-primary" href="{{ route('books.index') }}">Browse books →</a>
</div>

<form class="card mb-4 flex flex-wrap items-end gap-3 p-4" method="GET" action="{{ route('library') }}" role="search" aria-label="Find your books">
    <input type="hidden" name="type" value="{{ $filter }}">
    <div class="min-w-0 flex-1 basis-52"><label class="form-label" for="library-search">Search your library</label><input id="library-search" class="form-input" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Book, author, order or tracking number…"></div>
    <button class="btn-primary" type="submit">Search</button>
    @if($search !== '' || $filter !== 'all')<a class="btn-secondary" href="{{ route('library') }}">Clear filters</a>@endif
</form>
<nav aria-label="Library filters" class="mb-5 flex flex-wrap gap-2">
    @foreach(['all'=>'All books', 'pdf'=>'My PDFs', 'physical'=>'My orders'] as $key=>$label)
    <a class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold transition {{ $filter === $key ? 'border-teal-700 bg-teal-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' }}" href="{{ route('library', array_filter(['type'=>$key, 'q'=>$search], fn ($value) => $value !== '')) }}" @if($filter === $key) aria-current="page" @endif>
        {{ $label }}<span class="rounded-md px-1.5 py-0.5 text-xs font-bold {{ $filter === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $counts[$key] }}</span>
    </a>
    @endforeach
</nav>

@if($purchases->total())
<p class="mb-4 text-sm text-slate-500">{{ $purchases->total() }} {{ $purchases->total() === 1 ? 'book' : 'books' }}{{ $search !== '' ? ' matching “'.$search.'”' : '' }}</p>
@endif
<div class="space-y-3">
    @forelse($purchases as $purchase)
    @include('books.library-item', ['purchase' => $purchase])
    @empty
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
        <div class="mx-auto mb-5 grid h-16 w-16 place-items-center rounded-2xl bg-teal-50 text-2xl font-bold text-teal-700" aria-hidden="true">M</div>
        @if($search !== '')
        <h2 class="text-xl font-bold text-slate-900">No matching books</h2><p class="mt-2 text-slate-500">Try another title, author, order or tracking number.</p><a class="btn-secondary mt-6" href="{{ route('library', ['type'=>$filter]) }}">Clear search</a>
        @else
        <h2 class="text-xl font-bold text-slate-900">{{ $filter === 'physical' ? 'No book deliveries yet' : ($filter === 'pdf' ? 'Your PDF shelf is waiting' : 'Your next read starts here') }}</h2><p class="mt-2 text-slate-500">{{ $filter === 'physical' ? 'Your physical-book orders and tracking will appear here.' : 'Find a book you love and it will appear in your library.' }}</p><a class="btn-primary mt-6" href="{{ route('books.index') }}">Explore books →</a>
        @endif
    </div>
    @endforelse
</div>
<div class="mt-8">{{ $purchases->links() }}</div>
@endsection
