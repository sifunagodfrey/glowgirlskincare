@php
    $surfaceColours = $branding + [
        'background_color' => '#FDFBF6',
        'homepage_background_color' => '#FDFBF6',
        'topbar_background_color' => '#F8EFE1',
    ];
@endphp
<style id="site-branding">
    :root {
        --primary-color: {{ $branding['primary_color'] }};
        --primary-dark: color-mix(in srgb, var(--primary-color) 80%, black);
        --primary-light: color-mix(in srgb, var(--primary-color) 12%, white);
        --secondary-color: {{ $branding['secondary_color'] }};
        --secondary-dark: color-mix(in srgb, var(--secondary-color) 80%, black);
        --secondary-light: color-mix(in srgb, var(--secondary-color) 12%, white);
        --tertiary-color: {{ $branding['tertiary_color'] }};
        --tertiary-dark: color-mix(in srgb, var(--tertiary-color) 80%, black);
        --tertiary-light: color-mix(in srgb, var(--tertiary-color) 12%, white);
        --primary-foreground-color: {{ \App\Models\Core\Setting::brandSurfaceText($branding['primary_color']) }};
        --secondary-foreground-color: {{ \App\Models\Core\Setting::brandSurfaceText($branding['secondary_color']) }};
        --tertiary-foreground-color: {{ \App\Models\Core\Setting::brandSurfaceText($branding['tertiary_color']) }};
        --footer-color: var(--secondary-color);
        --footer-foreground-color: var(--secondary-foreground-color);
        --copyright-foreground-color: var(--primary-foreground-color);
        --background-color: {{ $surfaceColours['background_color'] }};
        --homepage-background-color: {{ $surfaceColours['homepage_background_color'] }};
        --homepage-foreground-color: {{ \App\Models\Core\Setting::brandSurfaceText($surfaceColours['homepage_background_color']) }};
        --topbar-background-color: {{ $surfaceColours['topbar_background_color'] }};
        --topbar-foreground-color: {{ \App\Models\Core\Setting::brandSurfaceText($surfaceColours['topbar_background_color']) }};
        --band-grey: color-mix(in srgb, var(--background-color) 93%, var(--primary-color));
    }
</style>
