@extends('layouts.portal')
@section('title','Website content')
@section('content')
<header class="portal-heading"><div><h1>Website content</h1><p>Publish services, facilities, testimonials and frequently asked questions.</p></div><a href="{{ route('settings') }}" class="btn secondary">Homepage & branding</a></header>
<details class="card card-content"><summary>Add website entry</summary>@include('admin.content-form',['entry'=>null])</details>
<div class="cards two panel-gap">@foreach($entries as $entry)<article class="card card-content">
<p class="kicker">{{ $entry->type }} · {{ $entry->published ? 'Published' : 'Draft' }}</p><h2>{{ $entry->title }}</h2>
<x-image :path="$entry->image" alt="" class="profile-image"/>
<details><summary>Edit entry</summary>@include('admin.content-form')</details>
<form method="POST" action="{{ route('content.delete',$entry) }}" class="panel-gap">@csrf @method('DELETE')<button class="btn danger small">Remove entry</button></form></article>@endforeach</div>
{{ $entries->links('shared.pagination') }}
@endsection
