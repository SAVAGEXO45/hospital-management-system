@extends($staff ? 'layouts.portal' : 'layouts.site')
@section('title','Book an appointment')
@section('content')
@if(!$staff)<header class="page-banner"><div class="wrap"><a href="{{ route('home') }}">Home</a><h1>Book an appointment</h1><p>Choose a doctor and check available times for your visit.</p></div></header>@endif
<div class="{{ $staff ? '' : 'wrap section' }}">
@if($staff)<header class="portal-heading"><div><h1>Book an appointment</h1><p>Schedule a visit for a registered patient.</p></div><a class="btn secondary" href="{{ route('patients.index') }}">Find patient</a></header>@endif
<div class="split aligned"><div class="card card-content">
<form method="POST" action="{{ route('appointments.store') }}" class="stack" data-booking>@csrf
@if($staff)<label>Patient ID<input name="patient_id" type="number" min="1" value="{{ old('patient_id', $patient?->id) }}" required></label>
@if($patient)<p>Booking for {{ $patient->name }} · {{ $patient->number }}</p>@endif @endif
<label>Department<select name="department_id" required data-department><option value="">Choose a department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id', request('department')) == $department->id)>{{ $department->name }}</option>@endforeach</select></label>
<label>Doctor<select name="doctor_id" required data-doctor><option value="">Choose a doctor</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}" data-department="{{ $doctor->department_id }}" data-slots="{{ route('slots', $doctor) }}" @selected(old('doctor_id', request('doctor')) == $doctor->id)>{{ $doctor->user->name }} · {{ $doctor->specialization }}</option>@endforeach</select></label>
<div class="form-grid">
<label>Appointment date<input name="date" type="date" min="{{ today()->toDateString() }}" max="{{ today()->addDays((int)($settings['booking_days'] ?? 60))->toDateString() }}" value="{{ old('date',request('date')) }}" required data-date></label>
<label>Available time<select name="time" required data-time data-selected="{{ old('time',request('time')) }}"><option value="">Choose a doctor and date</option></select></label></div>
<p class="muted" aria-live="polite" data-slot-status>Times are shown in the hospital’s local time zone.</p>
@if($staff || auth()->user()?->role === 'patient')
<label>Reason for visit <small>Optional</small><textarea name="reason" maxlength="2000" rows="3">{{ old('reason') }}</textarea></label>
<button class="btn primary">{{ $staff ? 'Confirm booking' : 'Submit appointment request' }}</button>
@else
<a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn primary" data-continue>{{ auth()->check() ? 'Open staff portal' : 'Sign in to submit a request' }}</a>
@guest<p>New to the portal? <a href="{{ route('register') }}" data-continue>Create a patient account</a></p>@endguest
@endif
</form></div>
<aside class="card card-content booking-help"><span class="soft-icon"><x-icon name="calendar"/></span><h2>Before your visit</h2>
<p>Online requests appear in your portal. Check the appointment status before travelling.</p>
<p>Cancellation is available up to {{ $settings['cancel_hours'] ?? 24 }} hours before the scheduled time.</p><a href="{{ route('site.contact') }}">Contact the hospital for booking assistance</a></aside>
</div></div>
@endsection
