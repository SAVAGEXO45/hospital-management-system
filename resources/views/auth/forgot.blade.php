@extends('layouts.site')
@section('title','Reset password')
@section('content')
<section class="section wrap"><div class="auth-panel card card-content"><h1>Reset password</h1><p>Enter the email address on your portal account.</p>
<form method="POST" action="{{ route('password.email') }}" class="stack">@csrf<label>Email address<input type="email" name="email" autocomplete="email" required></label><button class="btn primary">Request reset link</button></form></div></section>
@endsection
