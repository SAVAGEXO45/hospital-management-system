@php($week = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'])
<p class="muted">Weekly hours use {{ config('app.timezone') }}.</p>
<ul class="row-list">@forelse($doctor->schedules->sortBy('weekday') as $schedule)<li>{{ $week[$schedule->weekday] }} · {{ substr($schedule->opens_at,0,5) }} to {{ substr($schedule->closes_at,0,5) }}</li>@empty<li>No weekly hours on file.</li>@endforelse</ul>
<form class="filters panel-gap" method="POST" action="{{ $scheduleAction }}">@csrf
<label>Day<select name="weekday">@foreach($week as $key=>$day)<option value="{{ $key }}" @selected(old('weekday') == $key)>{{ $day }}</option>@endforeach</select></label>
<label>Opens<input type="time" name="opens_at" value="{{ old('opens_at') }}" required></label><label>Closes<input type="time" name="closes_at" value="{{ old('closes_at') }}" required></label>
<button class="btn primary">Save day</button></form>
