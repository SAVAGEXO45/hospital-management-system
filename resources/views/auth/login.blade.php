@extends('layouts.site')
@section('title','Sign in')
@section('content')
<section class="section wrap"><div class="auth-panel card"><div class="card-content">
<p class="kicker">Secure portal</p><h1>Sign in</h1><p>Access your hospital portal using the email on your account.</p>
<form method="POST" action="{{ route('login.store') }}" class="stack">@csrf
<label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn primary">Sign in</button></form>
<p><a href="{{ route('password.request') }}">Forgot password?</a> · <a href="{{ route('register',request()->only('booking','department','doctor','date','time')) }}">Create a patient account</a></p>
</div></div></section>
@endsection
