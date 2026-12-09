@extends('layouts.portal')
@section('title','Payment receipt')
@section('content')
<header class="portal-heading"><div><h1>Payment receipt</h1><p>{{ $payment->reference }}</p></div><button type="button" class="btn secondary" data-print>Print receipt</button></header>
<article class="card card-content"><h2>{{ \App\Support\Hospital::settings()['name'] ?? 'Hospital & Patient Care' }}</h2>
<dl class="detail-grid"><div><dt>Patient</dt><dd>{{ $invoice->patient->name }}</dd></div><div><dt>Invoice</dt><dd>{{ $invoice->number }}</dd></div>
<div><dt>Received</dt><dd><x-hospital-time :value="$payment->verified_at" /></dd></div><div><dt>Method</dt><dd>{{ ucfirst($payment->provider) }}</dd></div>
<div><dt>Amount received</dt><dd>{{ \App\Support\Hospital::money($payment->amount_minor) }}</dd></div></dl></article>
@endsection
