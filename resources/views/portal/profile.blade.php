@extends('layouts.portal')
@section('title','Account settings')
@section('content')
<header class="portal-heading"><div><h1>Account settings</h1><p>Manage your portal profile and password.</p></div></header>
<div class="cards two">
<article class="card card-content"><h2>Profile</h2><p>Sign-in email {{ $account->email }}</p>
<form method="POST" action="{{ route('account.update') }}" class="stack">@csrf @method('PATCH')
<label>Display name<input name="name" value="{{ old('name', $account->name) }}" required></label><button class="btn primary">Save profile</button></form></article>
<article class="card card-content"><h2>Change password</h2><form method="POST" action="{{ route('account.password') }}" class="stack">@csrf @method('PUT')
<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
<label>Confirm new password<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label><button class="btn primary">Update password</button></form></article>
</div>
@if($doctor)<article class="card card-content panel-gap"><h2>Weekly availability</h2>@include('shared.schedule',['scheduleAction'=>route('account.schedule')])</article>@endif
@endsection
