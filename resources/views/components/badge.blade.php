@props(['value', 'label'])
<span {{ $attributes->class(['badge', 'badge--'.$value]) }}>{{ $label }}</span>
