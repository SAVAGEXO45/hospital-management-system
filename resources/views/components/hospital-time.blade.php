@props(['value', 'format' => 'j M Y · H:i T'])
@if($value)
    <time datetime="{{ $value->toIso8601String() }}">{{ $value->format($format) }}</time>
@else
    —
@endif
