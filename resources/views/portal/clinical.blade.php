@extends('layouts.portal')
@section('title','Records and prescriptions')
@section('content')
<header class="portal-heading"><div><h1>Records & prescriptions</h1><p>Consultations and prescriptions available to your account.</p></div></header>
<div class="cards two"><article class="card card-content"><h2>Consultation records</h2><ul class="row-list">
@forelse($records as $record)<li><a href="{{ route('records.show',$record) }}"><x-hospital-time :value="$record->appointment->starts_at" format="j M Y" /></a> · {{ auth()->user()->role === 'patient' ? $record->appointment->doctor->user->name : $record->appointment->patient->name }}</li>
@empty<li>No consultation records available.</li>@endforelse</ul>{{ $records->links('shared.pagination') }}</article>
<article class="card card-content"><h2>Prescriptions</h2><ul class="row-list">@forelse($prescriptions as $rx)
<li><a href="{{ route('prescriptions.show',$rx) }}">Prescription <x-hospital-time :value="$rx->created_at" format="j M Y" /></a> · {{ auth()->user()->role === 'patient' ? $rx->appointment->doctor->user->name : $rx->appointment->patient->name }}</li>
@empty<li>No prescriptions available.</li>@endforelse</ul>{{ $prescriptions->links('shared.pagination') }}</article></div>
@endsection
