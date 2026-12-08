@extends('layouts.portal')
@section('title', ucfirst($role).' dashboard')
@section('content')
<header class="portal-heading"><div><p class="kicker">{{ ucfirst($role) }} portal</p><h1>{{ match($role) {'administrator'=>'Hospital overview','doctor'=>'Doctor workspace','nurse'=>'Nursing workspace','receptionist'=>'Reception workspace','patient'=>'My care dashboard'} }}</h1><p>{{ now()->format('l, j F Y') }} · Welcome, {{ auth()->user()->name }}</p></div>
<div class="actions">
@if($role === 'patient')<a class="btn primary" href="{{ route('booking') }}">Book an appointment</a>
@elseif(in_array($role,['administrator','receptionist']))<a class="btn primary" href="{{ route('appointments.create') }}">New appointment</a><a class="btn secondary" href="{{ route('patients.create') }}">Register patient</a>
@elseif($role === 'doctor')<a class="btn primary" href="{{ route('appointments.index',['date'=>today()->toDateString()]) }}">Today's appointments</a><a class="btn secondary" href="{{ route('account') }}">Availability</a>
@else<a class="btn primary" href="{{ route('patients.index') }}">Assigned patients</a>@endif
</div></header>
<div class="stats">@foreach($stats as $label=>$value)<div class="card stat"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@endforeach</div>
@if($role === 'nurse')
<article class="card card-content"><h2>Patient care</h2><p>Open an assigned patient to review shared clinical information, record vital signs, or add a care note.</p><a class="text-link" href="{{ route('patients.index') }}">Open assigned patient list</a></article>
@else
<div class="cards two"><article class="card card-content"><h2>Upcoming appointments</h2>
<ul class="row-list">@forelse($upcoming as $appointment)<li><a href="{{ route('appointments.show',$appointment) }}">{{ $appointment->starts_at->format('D, j M · H:i') }}</a> · {{ $role === 'patient' ? $appointment->doctor->user->name : $appointment->patient->name }} <span class="badge {{ $appointment->status }}">{{ ucfirst($appointment->status) }}</span></li>
@empty<li class="muted">No upcoming appointments.</li>@endforelse</ul><a class="text-link" href="{{ route('appointments.index') }}">All appointments</a></article>
<article class="card card-content"><h2>Appointment summary</h2><ul class="chart">@foreach(['pending','confirmed','completed','cancelled','no-show'] as $status)
<li><span>{{ ucfirst($status) }}</span><progress max="{{ max(1,$summary->sum()) }}" value="{{ $summary[$status] ?? 0 }}" aria-label="{{ $status }}"></progress><strong>{{ $summary[$status] ?? 0 }}</strong></li>
@endforeach</ul></article></div>
@endif
@if($role === 'administrator')
<div class="cards two panel-gap"><article class="card card-content"><h2>Recent registrations</h2><ul class="row-list">@forelse($registrations as $patient)<li><a href="{{ route('patients.show',$patient) }}">{{ $patient->name }}</a> · {{ $patient->number }}</li>@empty<li>No patients registered yet.</li>@endforelse</ul></article>
<article class="card card-content"><h2>Recent activity</h2><ul class="row-list">@forelse($activity as $event)<li>{{ $event->action }} · {{ $event->user?->name ?? 'System' }}<br><small>{{ $event->created_at->format('j M, H:i') }}</small></li>@empty<li>No recent activity.</li>@endforelse</ul></article></div>

<article class="card card-content panel-gap"><h2>Verified revenue over the last seven days</h2><ul class="chart">
@foreach($revenue as $date=>$total)<li><span>{{ $date }}</span><progress max="{{ max(1,$revenue->max()) }}" value="{{ $total }}" aria-label="{{ $date }}"></progress><strong>{{ \App\Support\Hospital::money($total) }}</strong></li>@endforeach
</ul><div class="actions"><a class="btn secondary" href="{{ route('reports',['report'=>'revenue']) }}">Revenue report</a><a class="btn secondary" href="{{ route('reports',['report'=>'outstanding']) }}">Outstanding invoices</a><a class="btn secondary" href="{{ route('invoices.create') }}">Create invoice</a></div></article>
@endif
@endsection
