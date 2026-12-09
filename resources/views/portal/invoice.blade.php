@extends('layouts.portal')
@section('title','Invoice '.$invoice->number)
@section('content')
@php($role = auth()->user()->role)
@php($balance = max(0,$invoice->total_minor-$invoice->paid_minor))
<header class="portal-heading"><div><h1>Invoice {{ $invoice->number }}</h1><p>{{ $invoice->patient->name }} · {{ $invoice->patient->number }} · Due <time datetime="{{ $invoice->due_date }}">{{ $invoice->due_date }}</time></p></div><button class="btn secondary" type="button" data-print>Print invoice</button></header>
<article class="card card-content"><h2>{{ \App\Support\Hospital::settings()['name'] ?? 'Hospital & Patient Care' }}</h2>
<p><span class="badge {{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span> · Issued <x-hospital-time :value="$invoice->created_at" /></p>
<div class="table-wrap"><table><thead><tr><th>Description</th><th>Quantity</th><th>Unit charge</th><th>Line total</th></tr></thead><tbody>
@foreach($invoice->items as $item)<tr><td>{{ $item->description }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Hospital::money($item->unit_minor) }}</td><td>{{ \App\Support\Hospital::money($item->quantity*$item->unit_minor) }}</td></tr>@endforeach
</tbody></table></div>
<dl class="detail-grid"><div><dt>Total</dt><dd>{{ \App\Support\Hospital::money($invoice->total_minor) }}</dd></div><div><dt>Paid</dt><dd>{{ \App\Support\Hospital::money($invoice->paid_minor) }}</dd></div><div><dt>Outstanding</dt><dd>{{ \App\Support\Hospital::money($balance) }}</dd></div></dl></article>
<article class="card card-content panel-gap noprint"><h2>Payments</h2><ul class="row-list">@forelse($invoice->payments as $payment)<li><span class="badge {{ $payment->status }}">{{ ucfirst($payment->status) }}</span> {{ $payment->reference }} · {{ \App\Support\Hospital::money($payment->amount_minor) }}
@if($payment->status === 'verified') <a href="{{ route('payments.receipt',$payment) }}">Receipt</a>
@elseif($payment->provider === 'paystack' && $payment->status === 'pending' && in_array($role,['patient','administrator'])) <a href="{{ route('paystack.callback',['reference'=>$payment->reference]) }}">Check payment status</a>@endif</li>@empty<li>No payment activity.</li>@endforelse</ul>
@if($balance > 0 && $role === 'patient')

    @php($pending = $invoice->payments->firstWhere('status','pending'))
    @if(config('hospital.paystack_key') && (!$pending || $pending->checkout_url))
    <form method="POST" action="{{ route('paystack.checkout',$invoice) }}" class="panel-gap">@csrf<button class="btn primary">{{ $pending ? 'Resume Paystack checkout' : 'Pay via Paystack' }}</button></form>
    @elseif(!config('hospital.paystack_key'))<p>Online checkout is currently unavailable. Contact the hospital for payment options.</p>@endif
@elseif($balance > 0 && $role === 'administrator')
    <details class="panel-gap"><summary>Record a received payment</summary><form class="stack panel-gap" method="POST" action="{{ route('payments.offline',$invoice) }}">@csrf<div class="form-grid">
    <label>Amount (NGN)<input name="amount" type="number" min="0.01" step="0.01" required></label>
    <label>Method<select name="provider"><option value="cash">Cash</option><option value="transfer">Bank transfer</option></select></label>
    <label>Unique payment reference<input name="reference" maxlength="60" required></label></div><button class="btn primary">Record payment</button></form></details>
@endif
</article>
@endsection
