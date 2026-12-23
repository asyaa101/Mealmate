@props(['items', 'selected' => null, 'label' => 'name', 'empty' => null])
@if ($empty !== null)<option value="">{{ $empty }}</option>@endif
@foreach ($items as $item)
    <option value="{{ $item->id }}" @selected((string) $selected === (string) $item->id)>{{ $item->$label }}</option>
@endforeach
