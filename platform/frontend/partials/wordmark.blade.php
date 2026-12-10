@php
    $variant = $variant ?? 'main';
    $siteName = $branding['site_name'] ?? config('app.name');
    $configuredLogo = \App\Models\Core\Setting::get('logo_' . $variant)
        ? $branding['logo_' . $variant]
        : (\App\Models\Core\Setting::get('logo_main') ? $branding['logo_main'] : null);
@endphp

@if ($configuredLogo)
    <img src="{{ $configuredLogo }}" alt="{{ $siteName }}"
        class="w-auto object-contain {{ $logoMaxWidthClass ?? 'max-w-[150px]' }} {{ $logoClass ?? 'h-9' }}">
@else
    <span class="block leading-none [font-family:'Brush_Script_MT',cursive] {{ $wordmarkClass ?? 'text-2xl text-text' }}">
        {{ $wordmarkText ?? $siteName }}
    </span>
@endif
