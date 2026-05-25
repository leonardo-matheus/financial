<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => $classes()]) }}
>
    {{ $slot }}
</button>
