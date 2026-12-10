@php
    $firstSlide = $heroSlides[0];
    $slideCopy = collect($heroSlides)->map(fn ($slide) => [
        'title' => $slide['title'],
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
    class="mx-auto max-w-[1920px] bg-[color:var(--homepage-background-color)] text-[color:var(--homepage-foreground-color)]">

    <div class="grid lg:aspect-[29/10] lg:grid-cols-[minmax(0,17fr)_minmax(0,23fr)]">
        <div class="flex min-h-[13rem] min-w-0 flex-col justify-center bg-[color:var(--secondary-color)] px-5 py-6 text-[color:var(--secondary-foreground-color)] min-[420px]:px-6 sm:px-8 sm:py-8 lg:min-h-0 lg:px-6 lg:py-10 xl:px-10 2xl:px-14">
            <div aria-live="off" :aria-live="playing && !hovered && !focused ? 'off' : 'polite'" aria-atomic="true">
                <h1 x-text="slides[active].title" class="line-clamp-2 break-words text-2xl font-extrabold leading-tight min-[420px]:text-[1.75rem] sm:text-3xl lg:min-h-[2lh] xl:min-h-0 xl:text-4xl 2xl:text-5xl">
                    {{ $firstSlide['title'] }}
                </h1>
                <p x-text="slides[active].description" class="mt-2 line-clamp-3 max-w-md break-words text-sm leading-relaxed lg:mt-3 lg:min-h-[2lh] xl:text-base">
                    {{ $firstSlide['description'] }}
                </p>
            </div>
            <a href="{{ $firstSlide['url'] }}" :href="slides[active].url" x-text="slides[active].label"
                class="mt-5 inline-flex min-h-11 w-fit max-w-full items-center justify-center self-center rounded-full bg-primary px-5 py-2.5 text-center text-sm font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 lg:mt-6 lg:self-start">
                {{ $firstSlide['label'] }}
            </a>
        </div>

        <div class="relative min-h-0 min-w-0 overflow-hidden">
            <div class="relative aspect-[9/5] w-full lg:absolute lg:inset-0 lg:h-full lg:aspect-auto" id="glowgirl-hero-photos">
                @foreach ($heroSlides as $slide)
                    <div x-show="active === {{ $loop->index }}" @unless($loop->first) x-cloak @endunless
                        class="absolute inset-0"
                        role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $slideCount }}">
                        <img src="{{ $slide['image'] }}" alt="{{ $slide['alt'] }}" width="1440" height="800"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                            decoding="async" class="h-full w-full object-cover object-center">
                    </div>
                @endforeach
            </div>

            <div class="absolute inset-x-0 bottom-2 flex justify-center gap-1 sm:bottom-4" aria-label="Choose a banner">
                @foreach ($heroSlides as $slide)
                    <button type="button" @click="active = {{ $loop->index }}"
                        aria-label="Show banner {{ $loop->iteration }}: {{ $slide['title'] }}"
                        :aria-current="active === {{ $loop->index }} ? 'true' : 'false'"
                        class="flex h-9 w-5 items-center justify-center sm:w-8">
                        <span aria-hidden="true" class="h-2.5 w-2.5 rounded-full border border-[#292218]"
                            :class="active === {{ $loop->index }} ? 'bg-[#292218] ring-2 ring-white' : 'bg-white'"></span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</section>
