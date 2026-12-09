@extends('layouts.portal')
@section('title','Consultation record')
@section('content')
<header class="portal-heading"><div><h1>Consultation record</h1><p>{{ $record->appointment->patient->name }} · {{ $record->appointment->doctor->user->name }} · <x-hospital-time :value="$record->appointment->starts_at" /></p></div><a class="btn secondary" href="{{ route('clinical') }}">Clinical records</a></header>
<article class="card card-content">
<p>Recorded <x-hospital-time :value="$record->created_at" /></p>
@foreach(['symptoms'=>'Symptoms','diagnosis'=>'Diagnosis','treatment'=>'Treatment plan'] as $field=>$label)<h2>{{ $label }}</h2><p class="preserve">{{ $record->{$field} }}</p>@endforeach
@if(auth()->user()->role !== 'patient')<h2>Clinical notes</h2><p class="preserve">{{ $record->notes ?: 'No internal notes recorded.' }}</p>
@if($record->attachment)<a href="{{ route('records.attachment',$record) }}">Download protected attachment</a>@endif @endif
</article>
@endsection
