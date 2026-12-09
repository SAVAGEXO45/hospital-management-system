@extends('layouts.site')
@section('title', $doctor->user->name)
@section('content')
<header class="page-banner"><div class="wrap"><a href="{{ route('site.doctors') }}">Doctor directory</a><h1>{{ $doctor->user->name }}</h1><p>{{ $doctor->specialization }} · {{ $doctor->department->name }}</p></div></header>
<section class="section wrap split aligned"><article class="card card-content">
<x-image :path="$doctor->image" :alt="$doctor->user->name" class="profile-image"/>
<h2>Qualifications and experience</h2><p>{{ $doctor->qualifications }}</p><p>{{ $doctor->experience }} years’ experience</p><p class="preserve">{{ $doctor->bio }}</p>
</article><div><h2>Availability</h2><p class="muted">Weekly hours use {{ config('app.timezone') }}.</p>
@forelse($doctor->schedules->sortBy('weekday') as $schedule)<p>{{ ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'][$schedule->weekday-1] }} · {{ substr($schedule->opens_at,0,5) }}–{{ substr($schedule->closes_at,0,5) }}</p>@empty<p>Online hours have yet to be added.</p>@endforelse
<p>Consultation fee {{ \App\Support\Hospital::money($doctor->fee_minor) }}</p>
<a class="btn primary" href="{{ route('booking',['doctor'=>$doctor->id,'department'=>$doctor->department_id]) }}">Book an appointment</a></div></section>
@endsection
