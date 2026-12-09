@extends('layouts.portal')
@section('title','Contact inbox')
@section('content')
<header class="portal-heading"><div><h1>Contact inbox</h1><p>General enquiries from the public website.</p></div></header>
<div class="cards two">@forelse($messages as $message)<article class="card card-content"><h2>{{ $message->name }}</h2><p><a href="mailto:{{ $message->email }}">{{ $message->email }}</a> · <x-hospital-time :value="$message->created_at" /></p><p class="preserve">{{ $message->message }}</p></article>@empty<p>No contact messages.</p>@endforelse</div>{{ $messages->links('shared.pagination') }}
@endsection
