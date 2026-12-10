{{-- --------------- --}}
{{-- Responsive nav link component --}}
{{-- --------------- --}}
@props(['href' => '#', 'active' => false])

<a href="{{ $href }}" {{ $attributes->class(['block w-full', 'font-semibold' => $active]) }}>
    {{ $slot }}
</a>