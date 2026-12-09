@props(['label', 'value' => null, 'days' => 60])
@php($today = today()->toImmutable())
<label>{{ $label }}<input type="date" name="date" min="{{ $today->toDateString() }}" max="{{ $today->addDays((int) $days)->toDateString() }}" value="{{ $value }}" data-date data-clock-min-days="0" data-clock-max-days="{{ (int) $days }}" required></label>
