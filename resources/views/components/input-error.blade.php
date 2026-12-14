@props(['messages', 'for' => null])

{{-- Pass `for` with the field's id: x-text-input points aria-describedby at
     "{id}-error", so the error list must carry that id to be announced. --}}
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'nw-error', 'role' => 'alert', 'id' => $for ? $for.'-error' : null]) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
