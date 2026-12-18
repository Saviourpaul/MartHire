@props(['points' => []])

@if ($points)
    <ul class="nw-ob-panel__list">
        @foreach ($points as $point)
            <li><x-icon name="check" /><span>{{ $point }}</span></li>
        @endforeach
    </ul>
@endif
