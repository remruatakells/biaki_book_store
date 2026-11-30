@extends('layouts.portal')
@section('title', 'Orders · Mizo E-Books')
@section('content')
@include('seller.orders.list')
@include('seller.books.dialog', ['dialogTitle' => 'Order details'])
@endsection
