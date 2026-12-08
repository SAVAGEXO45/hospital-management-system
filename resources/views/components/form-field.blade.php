@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => null, 'placeholder' => null, 'hint' => null, 'optional' => false, 'passwordToggle' => false])
@php
    $hasError = $errors->has($name);
    $description = collect([$hint ? "$name-hint" : null, $hasError ? "$name-error" : null])->filter()->implode(' ');
@endphp

<div class="form-field">
    <label for="{{ $name }}">
        <span>{{ $label }} @if($optional)<small class="field-optional">(optional)</small>@endif</span>
    </label>

    @if($options !== null)
        <select id="{{ $name }}" name="{{ $name }}" @if($hasError) aria-invalid="true" @endif
            @if($description) aria-describedby="{{ $description }}" @endif {{ $attributes }}>
            <option value="">{{ $placeholder }}</option>
            @foreach($options as $option)
                <option @selected((string) $value === $option)>{{ $option }}</option>
            @endforeach
        </select>
    @else
        @if($passwordToggle)<div class="password-control">@endif
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if($type !== 'password') value="{{ $value }}" @endif
            @if($placeholder !== null) placeholder="{{ $placeholder }}" @endif
            @if($hasError) aria-invalid="true" @endif
            @if($description) aria-describedby="{{ $description }}" @endif {{ $attributes }}>
        @if($passwordToggle)
            <button type="button" class="password-toggle" data-password-toggle aria-controls="{{ $name }}"
                aria-label="Show {{ strtolower($label) }}" data-label="{{ strtolower($label) }}" hidden>Show</button>
            </div>
        @endif
    @endif

    @if($hint)<small id="{{ $name }}-hint" class="field-hint">{{ $hint }}</small>@endif
    @error($name)<p id="{{ $name }}-error" class="field-error">{{ $message }}</p>@enderror
</div>
