@php($clock = now())
<time class="hospital-clock" data-hospital-clock="{{ $clock->getTimezone()->getName() }}" datetime="{{ $clock->toIso8601String() }}" title="Current hospital date and time">{{ $clock->format('D, j M Y · H:i:s T') }}</time>
