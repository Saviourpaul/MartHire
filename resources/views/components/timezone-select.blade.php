@props([
    'name' => 'timezone',
    'id' => null,
    'selected' => null,
    'placeholder' => null,
    'required' => false,
    // With nothing selected, fill in the person's own browser timezone (resources/js/app.js).
    'browserDefault' => false,
])
@php($selected = filled($selected) ? (string) $selected : null)
<select {{ $attributes->merge(['class' => 'nw-input']) }} id="{{ $id ?? $name }}" name="{{ $name }}"
    @if ($required) required @endif
    @if ($browserDefault && $selected === null) data-browser-timezone-default @endif>
    @if ($placeholder !== null)
        <option value="" @selected($selected === null)>{{ $placeholder }}</option>
    @endif
    @foreach (\App\Support\TimezoneOptions::grouped() as $region => $zones)
        @if ($region === 'UTC')
            @foreach ($zones as $value => $label)
                <option value="{{ $value }}" @selected($selected === $value)>{{ $label }}</option>
            @endforeach
        @else
            <optgroup label="{{ $region }}">
                @foreach ($zones as $value => $label)
                    <option value="{{ $value }}" @selected($selected === $value)>{{ $label }}</option>
                @endforeach
            </optgroup>
        @endif
    @endforeach
</select>
