@extends('layouts.site')
@section('title','Choose a new password')
@section('content')
<section class="section wrap"><div class="auth-panel card card-content"><h1>Choose a new password</h1>
<form method="POST" action="{{ route('password.store') }}" class="stack">@csrf<input type="hidden" name="token" value="{{ $token }}">
<label>Email address<input type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="username" required></label>
<label>New password<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
<label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
<button class="btn primary">Save new password</button></form></div></section>
@endsection
