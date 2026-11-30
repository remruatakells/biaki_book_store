@extends('layouts.portal')
@section('title', 'Payment successful · Mizo E-Books')
@section('content')
<section class="mx-auto max-w-2xl py-3 sm:py-7" aria-labelledby="payment-success-title">
    @include('books.payment-success-content')
</section>
@endsection
