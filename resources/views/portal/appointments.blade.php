@extends('layouts.portal')
@section('title','Appointments')
@section('content')
<header class="portal-heading"><div><h1>Appointments</h1><p>Review and manage scheduled visits.</p></div>
@if(auth()->user()->role !== 'doctor')<a class="btn primary" href="{{ route(auth()->user()->role === 'patient' ? 'booking' : 'appointments.create') }}">Book appointment</a>@endif</header>
<form method="GET" class="filters"><label>Status<select name="status"><option value="">All statuses</option>@foreach(['pending','confirmed','completed','cancelled','no-show'] as $state)<option value="{{ $state }}" @selected(request('status')===$state)>{{ ucfirst($state) }}</option>@endforeach</select></label>
<label>Date<input type="date" name="date" value="{{ request('date') }}"></label>
@if(auth()->user()->role !== 'patient')<label>Patient name or number<input name="q" value="{{ request('q') }}"></label>@endif
<button class="btn secondary">Filter</button><a href="{{ route('appointments.index') }}">Clear</a></form>
<div class="card table-wrap"><table><thead><tr><th>Date and time</th><th>Patient</th><th>Doctor</th><th>Department</th><th>Status</th><th>Visit</th></tr></thead>
<tbody>@forelse($appointments as $appointment)<tr>
<td>{{ $appointment->starts_at->format('j M Y · H:i') }}</td><td>{{ $appointment->patient->name }}</td><td>{{ $appointment->doctor->user->name }}</td><td>{{ $appointment->department->name }}</td>
<td><span class="badge {{ $appointment->status }}">{{ ucfirst($appointment->status) }}</span></td><td><a href="{{ route('appointments.show',$appointment) }}">Open appointment</a></td></tr>
@empty<tr><td colspan="6">No appointments match these filters.</td></tr>@endforelse</tbody></table></div>
{{ $appointments->links('shared.pagination') }}
@endsection
