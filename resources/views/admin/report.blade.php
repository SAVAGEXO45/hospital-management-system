@extends('layouts.portal')
@section('title','Reports')
@section('content')
@php($reports=['appointments'=>'Appointment statistics','registrations'=>'Patient registrations','doctors'=>'Doctor performance','departments'=>'Department statistics','revenue'=>'Verified revenue','outstanding'=>'Outstanding invoices','payments'=>'Payment history'])
<header class="portal-heading"><div><h1>Reports</h1><p>Review hospital operations by reporting period.</p></div><div class="actions noprint"><a class="btn secondary" href="{{ route('reports',compact('from','to','report')+['format'=>'csv']) }}">Export CSV</a><button class="btn secondary" type="button" data-print>Print report</button></div></header>
<form class="filters noprint" method="GET" data-report-range><label>Report<select name="report">@foreach($reports as $key=>$label)<option value="{{ $key }}" @selected($key===old('report',$report))>{{ $label }}</option>@endforeach</select></label>
<label>From<input type="date" name="from" value="{{ old('from',$from) }}" required></label><label>To<input type="date" name="to" min="{{ old('from',$from) }}" value="{{ old('to',$to) }}" required></label>
<button class="btn primary">Run report</button></form>
<div class="card card-content"><h2>{{ $reports[$report] }}</h2><p><time datetime="{{ $from }}">{{ $from }}</time> to <time datetime="{{ $to }}">{{ $to }}</time> · {{ config('app.timezone') }}</p>
@if(in_array($report,['appointments','registrations','doctors','departments','revenue']) && $rows->isNotEmpty())
@php($number = fn($row) => (float) preg_replace('/[^\d.]/','',(string) $row[1]))
<ul class="chart">@foreach($rows->take(20) as $row)<li><span>{{ ucfirst($row[0]) }}</span><progress aria-label="{{ $row[0] }}" max="{{ max(1,$rows->max($number)) }}" value="{{ $number($row) }}"></progress><strong>{{ $row[1] }}</strong></li>@endforeach</ul>
@endif
<div class="table-wrap"><table><thead><tr>@foreach($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($columns) }}">No records for this period.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
