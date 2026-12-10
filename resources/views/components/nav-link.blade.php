{{-- --------------- --}}
{{-- Nav link component --}}
{{-- --------------- --}}
@props(['href' => '#', 'active' => false])

<a href="{{ $href }}" {{ $attributes->class(['font-semibold' => $active]) }}>
    {{ $slot }}
</a>