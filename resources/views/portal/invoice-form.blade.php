@extends('layouts.portal')
@section('title','Create invoice')
@section('content')
<header class="portal-heading"><div><h1>Create invoice</h1><p>Add consultation, treatment, medication or other approved charges.</p></div><a class="btn secondary" href="{{ route('patients.index') }}">Find patient</a></header>
<div class="card card-content"><form class="stack" method="POST" action="{{ route('invoices.store') }}">@csrf
<div class="form-grid"><label>Patient ID<input type="number" name="patient_id" value="{{ old('patient_id',$patient?->id) }}" min="1" required></label>
<label>Due date<input type="date" name="due_date" min="{{ today()->toDateString() }}" value="{{ old('due_date', today()->toDateString()) }}" data-clock-min-days="0" required></label></div>
@if($patient)<p>{{ $patient->name }} · {{ $patient->number }}</p>@endif
@include('shared.items',['kind'=>'invoice'])<button class="btn primary">Issue invoice</button></form></div>
@endsection
