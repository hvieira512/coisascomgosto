@props(['name'])
<svg {{ $attributes->merge(['class' => 'icon', 'aria-hidden' => 'true', 'focusable' => 'false']) }}><use href="/static/icons/lucide.svg#{{ $name }}"></use></svg>
