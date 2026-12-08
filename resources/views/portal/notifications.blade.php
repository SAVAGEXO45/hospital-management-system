@extends('layouts.portal')
@section('title','Notifications')
@section('content')
<header class="portal-heading"><div><h1>Notifications</h1><p>Updates from your hospital portal.</p></div>
<form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn secondary">Mark all as read</button></form></header>
<article class="card card-content"><ul class="row-list">@forelse($notifications as $notice)
<li>@unless($notice->read_at)<span class="badge pending">Unread</span>@endunless {{ $notice->data['message'] }}<br><small>{{ $notice->created_at->format('j M Y · H:i') }}</small>
@php($target = ['billing'=>'billing','clinical'=>'clinical','appointments'=>'appointments.index'][$notice->data['section']] ?? null)
@if($target)<a href="{{ route($target) }}">Open related section</a>@endif</li>
@empty<li>No notifications yet.</li>@endforelse</ul>{{ $notifications->links('shared.pagination') }}</article>
@endsection
