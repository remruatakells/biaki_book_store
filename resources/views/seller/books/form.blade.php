@extends('layouts.portal')
@section('title', ($book->exists ? 'Edit book' : 'Add book').' · Biaki Book Store')
@section('content')
<div class="mx-auto max-w-3xl"><div class="mb-7"><a class="text-sm font-semibold text-teal-700 hover:underline" href="{{ route('seller.catalogue') }}">← Back to catalogue</a><h1 class="page-title mt-3">{{ $book->exists ? 'Edit your book' : 'Add a new book' }}</h1><p class="page-subtitle">Choose PDF for an instant download or Physical for a book shipped to the buyer.</p></div>
@include('seller.books.fields')</div>

@endsection
