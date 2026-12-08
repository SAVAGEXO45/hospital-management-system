<div data-item><div class="form-grid">
@if($kind === 'invoice')
<label>Description<input name="items[{{ $index }}][description]" maxlength="200" value="{{ $line['description'] ?? '' }}" required></label>
<label>Quantity<input type="number" name="items[{{ $index }}][quantity]" min="1" max="1000" value="{{ $line['quantity'] ?? 1 }}" required></label>
<label>Unit charge (NGN)<input type="number" name="items[{{ $index }}][unit]" min="0.01" step="0.01" max="99999999.99" value="{{ $line['unit'] ?? '' }}" required></label>
@else
@foreach(['medication','dosage','frequency','duration'] as $field)<label>{{ ucfirst($field) }}<input name="items[{{ $index }}][{{ $field }}]" maxlength="200" value="{{ $line[$field] ?? '' }}" required></label>@endforeach
@endif
</div><button class="btn danger small" data-remove-item type="button">Remove line</button></div>
