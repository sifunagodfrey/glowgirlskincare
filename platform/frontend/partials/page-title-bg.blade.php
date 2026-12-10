@php
    $titleImage = $image ?? null;
    if (blank($titleImage) && ! isset($assetName)) {
        foreach (['page-title-banner.webp', 'page-title-banner.jpg', 'page-title-banner.avif', 'page-title-banner.png'] as $candidate) {
            if (is_file(public_path('images/' . $candidate))) {
                $titleImage = \App\Models\Core\Setting::brandAsset($candidate);
                break;
            }
        }
    }
    $titleImage = filled($titleImage)
        ? $titleImage
        : \App\Models\Core\Setting::brandAsset($assetName ?? 'glowgirl-title-general.webp');
@endphp

<div class="pointer-events-none absolute inset-0 overflow-hidden bg-[#513d2d]" aria-hidden="true">
    <img src="{{ $titleImage }}" alt="" width="1800" height="600" decoding="async"
        class="h-full w-full object-cover object-center">
    <div class="absolute inset-0 bg-black/55"></div>
</div>
