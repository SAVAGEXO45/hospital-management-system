@extends('layouts.portal')
@section('title','Billing and payments')
@section('content')
<header class="portal-heading"><div><h1>Billing & payments</h1><p>Review invoices, balances and receipts.</p></div>
@if(auth()->user()->role === 'administrator')<a href="{{ route('invoices.create') }}" class="btn primary">Create invoice</a>@endif</header>
<form method="GET" class="filters"><label>Invoice number or patient<input name="q" value="{{ request('q') }}"></label>
<label>Status<select name="status"><option value="">All statuses</option>@foreach(['outstanding','partial','paid'] as $key)<option @selected(request('status')===$key)>{{ $key }}</option>@endforeach</select></label><button class="btn secondary">Filter</button></form>
<div class="card table-wrap"><table><thead><tr><th>Invoice</th><th>Patient</th><th>Due</th><th>Total</th><th>Balance</th><th>Status</th></tr></thead>
<tbody>@forelse($invoices as $invoice)<tr><td><a href="{{ route('invoices.show',$invoice) }}">{{ $invoice->number }}</a></td><td>{{ $invoice->patient->name }}</td><td><time datetime="{{ $invoice->due_date }}">{{ $invoice->due_date }}</time></td>
<td>{{ \App\Support\Hospital::money($invoice->total_minor) }}</td><td>{{ \App\Support\Hospital::money(max(0,$invoice->total_minor-$invoice->paid_minor)) }}</td><td><span class="badge {{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span></td></tr>
@empty<tr><td colspan="6">No invoices available.</td></tr>@endforelse</tbody></table></div>{{ $invoices->links('shared.pagination') }}
<h2 class="space-top">Payment history</h2><div class="card card-content"><ul class="row-list">@forelse($payments as $payment)<li><a href="{{ route('payments.receipt',$payment) }}">{{ $payment->reference }}</a> · {{ \App\Support\Hospital::money($payment->amount_minor) }} · {{ $payment->provider }} · <x-hospital-time :value="$payment->verified_at" /></li>@empty<li>No verified payments.</li>@endforelse</ul>{{ $payments->links('shared.pagination') }}</div>
@endsection
