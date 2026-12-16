@props(['value'])

@if ($value)
    <time datetime="{{ $value->toIso8601String() }}">{{ $value->translatedFormat('j M Y, H:i') }} {{ $value->format('T') }}</time>
@else
    -
@endif
