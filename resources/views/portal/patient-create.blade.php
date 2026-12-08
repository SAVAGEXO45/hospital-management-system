@extends('layouts.portal')
@section('title','Register patient')
@section('content')
<header class="portal-heading"><div><h1>Register patient</h1><p>Create a patient record for hospital visits.</p></div></header>
<div class="card card-content"><form method="POST" action="{{ route('patients.store') }}" class="stack">@csrf
@include('shared.patient-fields')<button class="btn primary">Save patient</button></form></div>
@endsection
