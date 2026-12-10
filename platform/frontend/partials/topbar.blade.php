@php
    $contact = \App\Models\Core\Setting::siteContact();
    $phone = $contact['phone'] ?: '0793830182';

    $topbarSlides = [
        [
            'label' => "Call us {$phone} to Order",
            'url' => $contact['phone'] ? $contact['phone_href'] : 'tel:0793830182',
        ],
        [
            'label' => 'WhatsApp Us for Enquiries',
            'url' => $contact['whatsapp_url'] ?: 'https://wa.me/254793830182',
        ],
        [
            'label' => 'We have promotion today',
            'url' => route('frontend.limited-offers'),
        ],
    ];
@endphp

<div role="region" aria-label="Ordering and promotions"
    x-data="{
        active: 0,
        playing: false,
        hovered: false,
        focused: false,
        timer: null,
        count: {{ count($topbarSlides) }},
        init() {
            this.playing = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.timer = window.setInterval(() => {
                if (this.playing && !this.hovered && !this.focused && !document.hidden) this.next();
            }, 5000);
        },
        next() {
            this.active = (this.active + 1) % this.count;
        },
        destroy() {
            window.clearInterval(this.timer);
        }
    }"
    @mouseenter="hovered = true" @mouseleave="hovered = false"
    @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget)"
    class="relative grid min-h-11 grid-cols-1 overflow-hidden bg-[color:var(--secondary-color)] text-center text-[color:var(--secondary-foreground-color)] text-xs font-semibold sm:text-sm">
    @foreach ($topbarSlides as $index => $slide)
        <a href="{{ $slide['url'] }}"
            @if ($index === 1) target="_blank" rel="noopener" @endif
            @unless ($loop->first) x-cloak @endunless
            x-show="active === {{ $index }}"
            :aria-hidden="active !== {{ $index }}"
            :tabindex="active === {{ $index }} ? 0 : -1"
            x-transition:enter="transition-transform duration-300 ease-out motion-reduce:duration-0"
            x-transition:enter-start="-translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition-transform duration-300 ease-out motion-reduce:duration-0"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="col-start-1 row-start-1 flex min-h-11 items-center justify-center bg-[color:var(--secondary-color)] px-12 py-1.5 uppercase no-underline hover:no-underline focus-visible:outline focus-visible:-outline-offset-2">
            {{ $slide['label'] }}
        </a>
    @endforeach

    <button type="button" x-cloak @click="next()"
        aria-label="Next announcement"
        class="absolute inset-y-0 right-0 z-10 grid w-11 place-items-center hover:bg-black/10 focus-visible:outline focus-visible:-outline-offset-2">
        <i aria-hidden="true" class="fas fa-chevron-right text-[10px]"></i>
    </button>
</div>
