@extends('layouts.portal')
@section('title','Patient profile')
@section('content')
@php($role = auth()->user()->role)
<header class="portal-heading"><div><h1>{{ $patient->name }}</h1><p>Patient number {{ $patient->number }} @if(in_array($role,['administrator','receptionist']))· Internal ID {{ $patient->id }}@endif</p></div><div class="actions">
@if(in_array($role,['administrator','receptionist']))<a class="btn primary" href="{{ route('appointments.create',['patient_id'=>$patient->id]) }}">Book appointment</a>@endif
@if($role === 'administrator')<a class="btn secondary" href="{{ route('invoices.create',['patient_id'=>$patient->id]) }}">Create invoice</a>@endif
</div></header>
<div class="cards two"><article class="card card-content"><h2>Patient information</h2>
<dl class="detail-grid"><div><dt>Date of birth</dt><dd><time datetime="{{ $patient->birth_date }}">{{ $patient->birth_date }}</time></dd></div><div><dt>Gender</dt><dd>{{ $patient->gender }}</dd></div>
<div><dt>Phone</dt><dd>{{ $patient->phone }}</dd></div><div><dt>Email</dt><dd>{{ $patient->email ?: '—' }}</dd></div>
<div><dt>Address</dt><dd>{{ $patient->address }}</dd></div><div><dt>Emergency contact</dt><dd>{{ $patient->emergency_contact ?: '—' }}</dd></div>
@if($clinical || $role === 'patient')<div><dt>Blood group</dt><dd>{{ $patient->blood_group ?: 'Unrecorded' }}</dd></div>@endif</dl>
@if(in_array($role,['administrator','receptionist','patient']))
<details class="panel-gap"><summary>Update details</summary><form class="stack space-top" method="POST" action="{{ route('patients.update',$patient) }}">@csrf @method('PATCH')
@include('shared.patient-fields',['contactOnly'=>$role === 'patient', 'hideBloodGroup'=>$role === 'receptionist'])<button class="btn primary">Save updates</button></form></details>@endif
@if($role === 'administrator' && !$patient->user_id)
<details class="panel-gap"><summary>Create linked portal account</summary>
<form method="POST" class="stack panel-gap" action="{{ route('patients.link',$patient) }}">@csrf
<label>Verified patient email<input type="email" name="email" value="{{ $patient->email }}" required></label>
<div class="form-grid"><label>Initial password<input type="password" name="password" minlength="12" autocomplete="new-password" required></label><label>Confirm password<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label></div>
<button class="btn primary">Link account</button></form></details>@endif
</article>
@if($role !== 'nurse')<article class="card card-content"><h2>Appointment history</h2><ul class="row-list">@forelse($appointments as $appointment)<li><a href="{{ route('appointments.show',$appointment) }}"><x-hospital-time :value="$appointment->starts_at" /></a> · {{ $appointment->doctor->user->name }} <span class="badge {{ $appointment->status }}">{{ $appointment->status }}</span></li>@empty<li>No appointments on record.</li>@endforelse</ul>{{ $appointments->links('shared.pagination') }}</article>@endif
@if($clinical)
<article class="card card-content"><h2>Medical history</h2><p class="preserve">{{ $patient->medical_history ?: 'No clinical history has been recorded.' }}</p>
@if($role === 'doctor')<form class="stack" method="POST" action="{{ route('patients.history',$patient) }}">@csrf @method('PATCH')
<label>Update history<textarea name="medical_history" rows="4">{{ old('medical_history',$patient->medical_history) }}</textarea></label><button class="btn primary">Save medical history</button></form>@endif
</article>@endif
@if($role === 'nurse')<article class="card card-content"><h2>Record patient care</h2>
<form class="stack" method="POST" action="{{ route('nursing.store',$patient) }}">@csrf
<label>Vital signs<input name="vitals" value="{{ old('vitals') }}" maxlength="255" required></label>
<label>Nursing note<textarea name="notes" rows="4" required>{{ old('notes') }}</textarea></label>
<button class="btn primary">Save nursing note</button></form>

</article>@endif
@if($clinical)<article class="card card-content">@include('shared.nursing-notes')</article>@endif
</div>
@endsection
