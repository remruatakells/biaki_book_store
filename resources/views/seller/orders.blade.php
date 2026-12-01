@extends('layouts.portal')
@section('title', 'Orders · Biaki Book Store')
@section('content')
@include('seller.orders.list')
@include('seller.books.dialog', ['dialogTitle' => 'Order details'])
@endsection
