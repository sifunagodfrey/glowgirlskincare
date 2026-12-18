@php
    $firstSlide = $heroSlides[0];
    // Split a title at its first "?" so the question can be shown in the primary colour.
    $splitTitle = function ($title) {
        if (preg_match('/^(.*?\?)(.*)$/su', (string) $title, $m)) {
            return [$m[1], $m[2]];
        }

        return ['', (string) $title];
    };
    [$firstTitleLead, $firstTitleRest] = $splitTitle($firstSlide['title']);
    $slideCopy = collect($heroSlides)->map(fn ($slide) => [
        'title' => $slide['title'],
        'titleLead' => $splitTitle($slide['title'])[0],
        'titleRest' => $splitTitle($slide['title'])[1],
        'category' => $slide['category'] ?? null,
        'description' => $slide['description'],
        'label' => $slide['label'],
        'url' => $slide['url'],
    ])->all();
    $slideCount = count($heroSlides);
@endphp

<section aria-label="Explore Glowgirl skincare" aria-roledescription="carousel"
    x-data="{
        active: 0,
        slides: @js($slideCopy),
        playing: false,
        hovered: false,
        focused: false,
        timer: null,
        init() {
            if (this.slides.length < 2) return;

            this.playing = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.timer = window.setInterval(() => {
                if (this.playing && !this.hovered && !this.focused && !document.hidden) this.go(1);
            }, 6000);
        },
        go(step) {
            this.active = (this.active + step + this.slides.length) % this.slides.length;
        },
        destroy() {
            window.clearInterval(this.timer);
        }
    }"
    @mouseenter="hovered = true" @mouseleave="hovered = false"
    @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget)"
    @keydown.left.prevent="go(-1)" @keydown.right.prevent="go(1)"
    class="relative mx-auto max-w-[1920px] bg-[color:var(--homepage-background-color)] text-[color:var(--homepage-foreground-color)]">

    {{-- Whole-banner click target: always follows the active slide's URL.
         Hidden from keyboard/screen readers because the CTA button below is the accessible link. --}}
    <a href="{{ $firstSlide['url'] }}" :href="slides[active].url" tabindex="-1" aria-hidden="true"
        class="absolute inset-0 z-[15]"></a>

    {{-- Mobile: photo sits behind the text. Desktop (lg+): text panel + large photo side by side. --}}
    <div class="relative grid lg:aspect-[29/10] lg:grid-cols-[minmax(0,10fr)_minmax(0,11fr)]">

        {{-- Text side --}}
        <div class="relative flex min-h-[15rem] min-w-0 flex-col justify-center px-6 pb-12 pt-8 text-[color:var(--secondary-foreground-color)] max-lg:z-10 sm:px-10 sm:pb-14 sm:pt-10 lg:min-h-0 lg:px-10 lg:py-8 xl:px-14 xl:py-10 2xl:px-20">
            {{-- Colour layer: semi-transparent on mobile so the photo shows through (raise/lower opacity-80 to taste), solid on desktop --}}
            <div aria-hidden="true" class="absolute inset-0 bg-[color:var(--secondary-color)] opacity-80 lg:opacity-100"></div>
            {{-- Soft light wash for a premium, layered feel --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-br from-white/40 via-transparent to-black/5"></div>

            <div class="relative mx-auto w-full max-w-xl text-center md:mx-0 md:text-left">
                <p class="mb-3 flex items-center justify-center gap-3 text-[11px] font-bold uppercase tracking-[0.28em] text-primary md:justify-start lg:text-xs">
                    <span aria-hidden="true" class="hidden h-px w-10 bg-primary md:block"></span>
                    {{-- Shows the current banner's category name (follows category renames) --}}
                    <span x-text="slides[active].category || 'Glowgirl Skincare'">{{ $firstSlide['category'] ?? 'Glowgirl Skincare' }}</span>
                </p>

                <div aria-live="off" :aria-live="playing && !hovered && !focused ? 'off' : 'polite'" aria-atomic="true">
                    <h1 class="line-clamp-3 break-words font-serif text-3xl font-bold leading-[1.1] tracking-tight sm:text-4xl lg:text-3xl xl:text-4xl 2xl:text-5xl">
                        <span class="block text-primary" x-text="slides[active].titleLead">{{ $firstTitleLead }}</span><span class="block" x-text="slides[active].titleRest">{{ $firstTitleRest }}</span>
                    </h1>
                    <p x-text="slides[active].description"
                        class="mx-auto mt-3 line-clamp-3 max-w-md break-words text-sm leading-relaxed opacity-90 hidden md:block md:mx-0 lg:mt-4 xl:text-base 2xl:text-lg">
                        {{ $firstSlide['description'] }}
                    </p>
                </div>

                <a href="{{ $firstSlide['url'] }}" :href="slides[active].url"
                    class="relative mt-5 inline-flex min-h-12 w-fit max-w-full items-center justify-center gap-3 rounded-full bg-primary px-7 py-2.5 text-center text-sm font-bold text-white shadow-lg shadow-black/10 transition hover:brightness-110 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 lg:mt-6 lg:px-9 lg:text-base">
                    <span x-text="slides[active].label">{{ $firstSlide['label'] }}</span>
                    <i class="fas fa-arrow-right text-sm" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        {{-- Photo side: full-bleed background on mobile, large right column on lg+ --}}
        <div class="min-h-0 min-w-0 overflow-hidden max-lg:absolute max-lg:inset-0 lg:relative">
            <div class="absolute inset-0 h-full w-full" id="glowgirl-hero-photos">
                @foreach ($heroSlides as $slide)
                    <div x-show="active === {{ $loop->index }}" @unless($loop->first) x-cloak @endunless
                        class="absolute inset-0"
                        role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $slideCount }}">
                        <img src="{{ $slide['image'] }}" alt="{{ $slide['alt'] }}" width="1440" height="800"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                            decoding="async" class="h-full w-full object-cover object-center">
                    </div>
                @endforeach
                {{-- Gentle edge fade where the photo meets the text panel --}}
                <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 hidden w-24 bg-gradient-to-r from-black/5 to-transparent lg:block"></div>
            </div>
        </div>

        {{-- Dots: above the click-through link so they stay clickable.
             Centered on the whole banner on mobile, on the photo column on lg+. --}}
        <div class="absolute inset-x-0 bottom-3 z-20 flex justify-center gap-1 sm:bottom-6 lg:left-[47.6%]" aria-label="Choose a banner">
            @foreach ($heroSlides as $slide)
                <button type="button" @click="active = {{ $loop->index }}"
                    aria-label="Show banner {{ $loop->iteration }}: {{ $slide['title'] }}"
                    :aria-current="active === {{ $loop->index }} ? 'true' : 'false'"
                    class="flex h-9 w-6 items-center justify-center sm:w-9">
                    <span aria-hidden="true" class="h-2.5 rounded-full border border-[#292218] transition-all duration-300"
                        :class="active === {{ $loop->index }} ? 'w-7 bg-[#292218] ring-2 ring-white' : 'w-2.5 bg-white'"></span>
                </button>
            @endforeach
        </div>
    </div>
</section>
