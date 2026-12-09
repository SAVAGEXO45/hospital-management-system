@extends('layouts.portal')
@section('title','Appointment details')
@section('content')
@php($role = auth()->user()->role)
@php($state = $appointment->status)
@php($staff = in_array($role,['administrator','receptionist']))
@php($settings = \App\Support\Hospital::settings())
<header class="portal-heading"><div><h1>Appointment details</h1><p><x-hospital-time :value="$appointment->starts_at" format="l, j F Y · H:i T" /></p></div><a class="btn secondary" href="{{ route('appointments.index') }}">Appointments</a></header>
<div class="cards two"><article class="card card-content"><h2>Visit information</h2>
<dl class="detail-grid"><div><dt>Patient</dt><dd>{{ $appointment->patient->name }}</dd></div><div><dt>Doctor</dt><dd>{{ $appointment->doctor->user->name }}</dd></div><div><dt>Department</dt><dd>{{ $appointment->department->name }}</dd></div><div><dt>Status</dt><dd><span class="badge {{ $state }}">{{ ucfirst($state) }}</span></dd></div>
@if($appointment->checked_in_at)<div><dt>Checked in</dt><dd><x-hospital-time :value="$appointment->checked_in_at" /></dd></div>@endif</dl>
@if($role === 'patient' || $clinical)<h3>Reason for visit</h3><p class="preserve">{{ $appointment->reason ?? 'No reason recorded.' }}</p>@endif
@if($clinical)<a class="text-link" href="{{ route('patients.show',$appointment->patient) }}">Open patient profile</a>@endif
</article><article class="card card-content"><h2>Appointment actions</h2><div class="actions">
@php($actions = [])
@if($state === 'pending' && ($staff || $role === 'doctor')) @php($actions['confirmed'] = 'Confirm') @endif
@if(in_array($state,['pending','confirmed']) && !$appointment->checked_in_at && ($staff || ($role === 'patient' && $appointment->starts_at->gte(now()->addHours((int)($settings['cancel_hours'] ?? 24)))))) @php($actions['cancelled'] = 'Cancel appointment') @endif
@if($state === 'confirmed' && $staff && $appointment->starts_at->isToday() && !$appointment->checked_in_at) @php($actions['check-in'] = 'Check in') @endif
@if($state === 'confirmed' && ($staff || $role === 'doctor') && !$appointment->starts_at->isFuture() && !$appointment->checked_in_at) @php($actions['no-show'] = 'Mark no-show') @endif
@if($role === 'doctor' && $appointment->canComplete()) @php($actions['completed'] = 'Complete visit') @endif
@foreach($actions as $key=>$label)<form method="POST" action="{{ route('appointments.status',$appointment) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $key }}"><button class="btn {{ $key === 'cancelled' ? 'danger' : 'primary' }}">{{ $label }}</button></form>@endforeach
</div>
@if($staff && in_array($state,['pending','confirmed']) && !$appointment->checked_in_at)
<form class="stack panel-gap" method="POST" action="{{ route('appointments.reschedule',$appointment) }}" data-booking data-slots="{{ route('slots',$appointment->doctor) }}" data-timezone="{{ config('app.timezone') }}">@csrf @method('PATCH')
<div class="form-grid"><x-booking-date label="New date" :days="$settings['booking_days'] ?? 60" :value="old('date')" />
<label>Available time<select name="time" data-time data-selected="{{ old('time') }}" required></select></label></div>
<p aria-live="polite" data-slot-status></p><button class="btn secondary">Reschedule</button></form>
@elseif(!$actions)<p>No actions are available for this visit.</p>@endif
</article></div>
@if($clinical)
<div class="cards two panel-gap"><article class="card card-content"><h2>Consultation record</h2>@php($record = $appointment->medicalRecord)
<form class="stack" method="POST" action="{{ route('records.save',$appointment) }}" enctype="multipart/form-data">@csrf @method('PUT')
@foreach(['symptoms'=>'Symptoms','diagnosis'=>'Diagnosis','treatment'=>'Treatment plan','notes'=>'Internal notes'] as $field=>$label)
<label>{{ $label }}<textarea name="{{ $field }}" rows="2" @required($field !== 'notes')>{{ old($field,$record?->{$field}) }}</textarea></label>@endforeach
<label>Attachment (optional PDF, JPEG or PNG)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"></label>
<label class="check"><input type="checkbox" name="patient_visible" value="1" @checked(old('patient_visible',$record?->patient_visible))> Release diagnosis and treatment to patient</label>
<p class="muted">Internal notes and source attachments stay in the clinical workspace.</p>
<button class="btn primary">Save consultation</button></form></article>
<article class="card card-content"><h2>Create prescription</h2>
<form class="stack" method="POST" action="{{ route('prescriptions.store',$appointment) }}">@csrf
@include('shared.items',['kind'=>'prescription'])
<label>Additional instructions<textarea name="instructions" rows="2">{{ old('instructions') }}</textarea></label><button class="btn primary">Issue prescription</button></form>
@if($appointment->prescriptions->isNotEmpty())<h3 class="space-top">Issued prescriptions</h3><ul>@foreach($appointment->prescriptions as $rx)<li><a href="{{ route('prescriptions.show',$rx) }}"><x-hospital-time :value="$rx->created_at" /></a></li>@endforeach</ul>@endif
</article></div>
@elseif($role === 'patient')
<div class="card card-content panel-gap"><h2>Care documents</h2><a href="{{ route('clinical') }}">See released records and prescriptions</a></div>
@endif
@endsection
