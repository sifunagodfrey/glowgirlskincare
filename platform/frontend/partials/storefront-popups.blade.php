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
        class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-3xl overflow-auto rounded-xl border-0 bg-transparent p-0 backdrop:bg-black/60">
        <div class="relative grid overflow-hidden rounded-xl bg-secondary sm:grid-cols-2">
            <img src="{{ $whatsappPopup?->image_url ?: \App\Models\Core\Setting::brandAsset('glowgirl-popup-portrait.webp') }}"
                alt="" loading="lazy" class="h-44 w-full object-cover object-center sm:h-full sm:min-h-[28rem]">
            <div class="flex flex-col justify-center px-7 pb-8 pt-9 sm:px-9 sm:py-12">
                <p class="mb-2 text-2xl text-text [font-family:'Brush_Script_MT',cursive]">Glowgirl Skincare</p>
                <h2 id="glowgirl-popup-heading" class="text-3xl font-extrabold uppercase leading-tight text-text sm:text-4xl">
                    {{ $whatsappPopup?->heading ?: 'Find your skincare routine' }}
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-text">
                    {{ $whatsappPopup?->description ?: 'Chat with us about products, availability, or placing an order.' }}
                </p>
                <a href="{{ $popupLink }}" target="_blank" rel="noopener" @click="$el.closest('dialog').close()"
                    class="mt-7 flex min-h-12 items-center justify-center gap-2 rounded-lg bg-text px-5 py-3 text-sm font-bold text-white hover:bg-primary-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">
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
