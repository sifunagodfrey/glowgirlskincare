@php
    $whatsappPopup = null;
    $popupLink = null;
    if (request()->routeIs('frontend.home', 'frontend.products', 'frontend.products.show', 'frontend.categories', 'frontend.categories.show', 'frontend.search')
        && \App\Models\Core\Setting::get('storefront_whatsapp_popup_enabled', '1') === '1') {
        $popupLink = \App\Models\Core\Setting::whatsappLink('Hi Glowgirl! I would like help choosing skincare.');
        if ($popupLink && \Illuminate\Support\Facades\Schema::hasTable('su_storefront_popups')) {
            $whatsappPopup = \App\Models\Core\StorefrontPopup::where('is_active', true)->where('type', 'promotion')
                ->orderBy('position')->orderBy('id')->first();
        }
    }
@endphp

@if ($popupLink)
    <dialog x-data
        x-init="(() => {
            try {
                if (sessionStorage.getItem('glowgirl_whatsapp_popup_seen')) return;
            } catch {}
            setTimeout(() => {
                if ($el.open || document.querySelector('dialog[open]')) return;
                $el.showModal();
                try { sessionStorage.setItem('glowgirl_whatsapp_popup_seen', '1') } catch {}
            }, 2500);
        })()"
        @click.self="$el.close()"
        aria-labelledby="glowgirl-popup-heading"
        style="width: min(92vw, 30rem); height: min(92vw, 30rem); max-width: none; max-height: none;"
        class="m-auto overflow-hidden rounded-xl border-0 bg-transparent p-0 backdrop:bg-black/60">
        {{-- Perfect square: the photo fills it and the text sits on a soft fade at the bottom --}}
        <div class="relative h-full w-full overflow-hidden rounded-xl bg-secondary">
            <img src="{{ $whatsappPopup?->image_url ?: \App\Models\Core\Setting::brandAsset('glowgirl-popup-portrait.webp') }}"
                alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover object-center">

            <div class="absolute inset-x-0 bottom-0 px-6 pb-5 pt-20 text-center sm:px-8 sm:pb-6 sm:pt-24"
                style="background: linear-gradient(to top, var(--secondary-color) 0%, color-mix(in srgb, var(--secondary-color) 88%, transparent) 55%, transparent 100%);">
                <p class="mb-1 hidden text-2xl text-text [font-family:'Brush_Script_MT',cursive] sm:block">Glowgirl Skincare</p>
                <h2 id="glowgirl-popup-heading" class="text-xl font-extrabold uppercase leading-tight text-text sm:text-2xl">
                    {{ $whatsappPopup?->heading ?: 'Find your skincare routine' }}
                </h2>
                <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-text sm:text-sm">
                    {{ $whatsappPopup?->description ?: 'Chat with us about products, availability, or placing an order.' }}
                </p>
                <a href="{{ $popupLink }}" target="_blank" rel="noopener" @click="$el.closest('dialog').close()"
                    class="mt-3 flex min-h-11 items-center justify-center gap-2 rounded-lg bg-text px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">
                    <i class="fab fa-whatsapp text-lg" aria-hidden="true"></i>
                    WhatsApp Us
                </a>
            </div>

            <form method="dialog" class="absolute right-3 top-3">
                <button type="submit" aria-label="Close popup" autofocus
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-xl text-text shadow-sm hover:bg-secondary-light focus-visible:outline">
                    <span aria-hidden="true">&times;</span>
                </button>
            </form>
        </div>
    </dialog>
@endif
