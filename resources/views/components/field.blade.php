@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'rows' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    @if ($rows)
        <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes }} @if ($help) aria-describedby="{{ $name }}-help" @endif>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @unless (in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endunless {{ $attributes }} @if ($help) aria-describedby="{{ $name }}-help" @endif>
    @endif
    @if ($help)<small id="{{ $name }}-help">{{ $help }}</small>@endif
</div>
