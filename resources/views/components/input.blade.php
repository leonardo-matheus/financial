<div class="flex flex-col gap-1">
    <label for="{{ $id() }}" class="text-sm text-text-secondary font-medium">
        {{ $label }}
        @if ($required)
            <span class="text-accent-danger" aria-label="obrigatório">*</span>
        @endif
    </label>
    <input
        id="{{ $id() }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value ?? old($name) }}"
        @if ($required) required @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes->merge([
            'class' => 'bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-4 py-2 text-text-primary placeholder:text-text-muted focus-visible:border-accent',
        ]) }}
    />
    @error($name)
        <p class="text-sm text-accent-danger" role="alert">{{ $message }}</p>
    @enderror
</div>
