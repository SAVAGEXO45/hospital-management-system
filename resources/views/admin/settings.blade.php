@extends('layouts.portal')
@section('title','Hospital settings')
@section('content')
<header class="portal-heading"><div><h1>Hospital settings</h1><p>Configure public information and booking rules.</p></div></header>
<article class="card card-content"><form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="stack">@csrf
<div class="form-grid">@foreach($labels as $field=>$label)
<label>{{ $label }}
@if(in_array($field,['intro','about','mission','vision','values','emergency_text','privacy','terms']))
<textarea name="{{ $field }}" rows="{{ in_array($field,['privacy','terms']) ? 6 : 3 }}">{{ old($field,$settings[$field] ?? '') }}</textarea>
@else
<input name="{{ $field }}" type="{{ str_ends_with($field,'url') || in_array($field,['facebook','instagram']) ? 'url' : (in_array($field,['booking_days','cancel_hours']) ? 'number' : ($field === 'email' ? 'email' : 'text')) }}" value="{{ old($field,$settings[$field] ?? '') }}" @required(in_array($field,['name','booking_days','cancel_hours']))>
@endif
</label>@endforeach
<label>Hospital logo<input name="logo" type="file" accept=".jpg,.jpeg,.png,.webp"></label><label>Homepage photo<input name="hero_image" type="file" accept=".jpg,.jpeg,.png,.webp"></label></div>
<button class="btn primary">Save settings</button></form></article>
@endsection
