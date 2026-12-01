<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'Portal · Biaki Book Store')</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-mist text-slate-800">
<div class="min-h-screen lg:flex">
    @include('layouts.sidebar')
    <main class="min-w-0 flex-1 lg:ml-64">

        <div class="p-5 sm:p-8 lg:p-9">@if(session('success'))<div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">✓ {{ session('success') }}</div>@endif @if($errors->any())<div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-800"><p class="font-semibold">Please correct the highlighted details.</p></div>@endif @yield('content')</div>
    </main>
</div>
</body></html>
