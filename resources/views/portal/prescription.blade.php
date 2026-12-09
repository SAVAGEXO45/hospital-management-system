@extends('layouts.portal')
@section('title','Prescription')
@section('content')
<header class="portal-heading"><div><h1>Prescription</h1><p>{{ $prescription->appointment->patient->name }} · {{ $prescription->appointment->patient->number }}</p></div><button type="button" class="btn secondary" data-print>Print prescription</button></header>
<article class="card card-content"><p>{{ \App\Support\Hospital::settings()['name'] ?? 'Hospital & Patient Care' }} · Issued <x-hospital-time :value="$prescription->created_at" /></p>
<h2>{{ $prescription->appointment->doctor->user->name }}</h2><p>{{ $prescription->appointment->doctor->qualifications }}</p>
<div class="table-wrap"><table><thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Duration</th></tr></thead><tbody>
@foreach($prescription->items as $item)<tr><td>{{ $item->medication }}</td><td>{{ $item->dosage }}</td><td>{{ $item->frequency }}</td><td>{{ $item->duration }}</td></tr>@endforeach
</tbody></table></div>
@if($prescription->instructions)<h3 class="space-top">Instructions</h3><p class="preserve">{{ $prescription->instructions }}</p>@endif
</article>
@endsection
