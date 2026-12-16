@props(['name', 'label', 'options', 'selected' => null, 'placeholder' => null, 'required' => false])

<div>
    <label for="{{ $name }}" class="text-sm font-semibold">{{ $label }}@if ($required) <span class="text-danger">*</span>@endif</label>
    <select id="{{ $name }}" name="{{ $name }}" @required($required)
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-line bg-surface px-3 py-2 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30']) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $text)
            <option value="{{ $optionValue }}" @selected((string) old($name, $selected) === (string) $optionValue)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <p role="alert" class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
