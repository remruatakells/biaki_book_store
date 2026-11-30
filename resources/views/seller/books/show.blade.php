@extends('layouts.portal')
@section('title', $book->title.' · Seller catalogue')
@section('content')
<a class="mb-5 inline-block text-sm font-semibold text-teal-700 hover:underline" href="{{ route('seller.catalogue') }}">← Back to catalogue</a>
@include('seller.books.details')
@endsection
