@php($lines = old('items', [0=>[]]))
<div class="items" data-items data-next-index="{{ max(array_map('intval',array_keys($lines ?: [0=>[]]))) + 1 }}" data-limit="{{ $kind === 'invoice' ? 30 : 20 }}">
<div data-item-list>@foreach($lines as $index=>$line) @include('shared.item') @endforeach</div>
<template>@include('shared.item',['index'=>'__INDEX__','line'=>[]])</template>
<button type="button" class="btn secondary small" data-add-item>{{ $kind === 'invoice' ? 'Add charge' : 'Add medication' }}</button>
</div>
