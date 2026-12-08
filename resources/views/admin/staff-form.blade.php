@extends('layouts.portal')
@section('title','Staff account')
@section('content')
@php($editing = $member?->exists)
@php($doctor = $member?->doctor)
@php($nurse = $member?->nurse)
<header class="portal-heading"><div><h1>{{ $editing ? $member->name : 'Create staff account' }}</h1><p>Manage access and professional details.</p></div><a class="btn secondary" href="{{ route('staff.index') }}">Staff accounts</a></header>
<article class="card card-content"><form method="POST" action="{{ route('staff.save',$editing ? $member : []) }}" enctype="multipart/form-data" class="stack">@csrf
@if(!$editing)<label>Role<select name="role" required data-staff-role>
@foreach(['doctor','nurse','receptionist'] as $option)<option value="{{ $option }}" @selected(old('role') === $option)>{{ ucfirst($option) }}</option>@endforeach</select></label>
@else<p>{{ ucfirst($member->role) }} account</p>@endif
<div class="form-grid"><label>Name<input name="name" value="{{ old('name',$member?->name) }}" required></label>
<label>Email<input type="email" name="email" value="{{ old('email',$member?->email) }}" required></label>
<label>{{ $editing ? 'New password (optional)' : 'Initial password' }}<input type="password" name="password" minlength="12" autocomplete="new-password" @required(!$editing)></label>
<label>Confirm password<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" @required(!$editing)></label></div>
<input type="hidden" name="active" value="0"><label class="check"><input type="checkbox" name="active" value="1" @checked(old('active',$member?->active ?? true))> Account is active</label>
@if(!$editing || $doctor || $nurse)<div class="form-grid" data-staff-fields="doctor nurse">
<label>Department<select name="department_id"><option value="">Choose a department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id',$doctor?->department_id ?? $nurse?->department_id) == $department->id)>{{ $department->name }}</option>@endforeach</select></label>
<label>Qualifications<input name="qualifications" value="{{ old('qualifications',$doctor?->qualifications ?? $nurse?->qualifications) }}"></label></div>@endif
@if(!$editing || $doctor)<div class="stack" data-staff-fields="doctor">
<div class="form-grid"><label>Specialization<input name="specialization" value="{{ old('specialization',$doctor?->specialization) }}"></label>
<label>Years of experience<input type="number" name="experience" min="0" max="80" value="{{ old('experience',$doctor?->experience) }}"></label>
<label>Consultation fee (NGN)<input type="number" min="0" step="0.01" name="fee" value="{{ old('fee', $doctor ? number_format($doctor->fee_minor/100,2,'.','') : '') }}"></label>
<label>Doctor photograph<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label></div>
<label>Professional biography<textarea name="bio" rows="3">{{ old('bio',$doctor?->bio) }}</textarea></label>
<input type="hidden" name="published" value="0"><label class="check"><input type="checkbox" name="published" value="1" @checked(old('published',$doctor?->published))> Publish in the doctor directory</label>
@if($doctor?->published)<p><a href="{{ route('site.doctor',$doctor) }}">Open public profile</a></p>@endif
</div>@endif
<button class="btn primary">Save staff account</button></form></article>
@if($doctor)<article class="card card-content panel-gap"><h2>Doctor availability</h2>@include('shared.schedule',['scheduleAction'=>route('staff.schedule',$doctor)])</article>@endif
@if($nurse)<article class="card card-content panel-gap"><h2>Patient assignments</h2><ul class="row-list">@forelse($nurse->patients()->orderBy('name')->limit(50)->get() as $patient)
<li><a href="{{ route('patients.show',$patient) }}">{{ $patient->name }}</a> · ID {{ $patient->id }}</li>@empty<li>No assigned patients.</li>@endforelse</ul>
<form method="POST" class="filters panel-gap" action="{{ route('nurses.assign',$nurse) }}">@csrf
<label>Patient ID<input type="number" min="1" name="patient_id" required></label>
<label>Action<select name="action"><option value="add">Assign patient</option><option value="remove">Remove assignment</option></select></label><button class="btn primary">Save assignment</button><a href="{{ route('patients.index') }}">Look up patient</a></form></article>@endif
@endsection
