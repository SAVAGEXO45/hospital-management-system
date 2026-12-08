@props(['path', 'alt' => '', 'class' => '', 'eager' => false])
@if($path)
<img class="{{ $class }}" src="{{ str_starts_with($path,'branding/') ? route('media', basename($path)) : asset('images/'.basename($path)) }}" alt="{{ $alt }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
@endif
