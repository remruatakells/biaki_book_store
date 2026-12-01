@extends('layouts.app')
@section('title', 'Login · Biaki Book Store')
@section('content')
<section class="mx-auto max-w-md py-6 sm:py-12">
    <div class="card overflow-hidden"><div class="bg-ink px-7 py-8 text-white"><p class="text-sm font-semibold uppercase tracking-[.18em] text-gold">Welcome back</p><h1 class="mt-2 text-3xl font-bold">Continue reading.</h1><p class="mt-2 text-slate-300">Access your library or manage your book store.</p></div>
    <form class="space-y-5 p-7" method="POST" action="{{ route('login') }}">@csrf
        <div><label class="form-label" for="email">Email address</label><input class="form-input @error('email') border-rose-500 @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
        <div><label class="form-label" for="password">Password</label><input class="form-input @error('password') border-rose-500 @enderror" id="password" name="password" type="password" autocomplete="current-password" required>@error('password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input class="rounded border-slate-300 text-brand focus:ring-brand" type="checkbox" name="remember" value="1"> Remember me on this device</label>
        <button class="btn-primary w-full" type="submit">Login</button>
    </form><div class="border-t bg-slate-50 px-7 py-4 text-center text-sm text-slate-600">New here? <a class="font-semibold text-brand hover:underline" href="{{ route('register') }}">Create an account</a></div></div>
</section>
@endsection
