@php($week = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'])
<ul class="row-list">@forelse($doctor->schedules->sortBy('weekday') as $schedule)<li>{{ $week[$schedule->weekday] }} · {{ substr($schedule->opens_at,0,5) }} to {{ substr($schedule->closes_at,0,5) }}</li>@empty<li>No weekly hours on file.</li>@endforelse</ul>
<form class="filters panel-gap" method="POST" action="{{ $scheduleAction }}">@csrf
<label>Day<select name="weekday">@foreach($week as $key=>$day)<option value="{{ $key }}">{{ $day }}</option>@endforeach</select></label>
<label>Opens<input type="time" name="opens_at" required></label><label>Closes<input type="time" name="closes_at" required></label>
<button class="btn primary">Save day</button></form>
