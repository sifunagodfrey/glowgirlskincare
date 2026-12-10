@php
    $railId = 'rail-' . (string) \Illuminate\Support\Str::uuid();
@endphp
<div class="relative min-w-0"
    x-data="{
        hasPrevious: false,
        hasNext: false,
        sync() {
            const track = this.$refs.track;
            this.hasPrevious = track.scrollLeft > 2;
            this.hasNext = track.scrollWidth - track.clientWidth - track.scrollLeft > 2;
        },
        move(direction) {
            const track = this.$refs.track;
            const card = track.firstElementChild;
            if (!card) return;
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            track.scrollBy({
                left: direction * (card.getBoundingClientRect().width + gap),
                behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
            });
        }
    }" x-init="$nextTick(() => sync())" @resize.window.debounce.100ms="sync()">
    <ul id="{{ $railId }}" x-ref="track" @scroll.passive="sync()"
        class="grid grid-flow-col snap-x snap-mandatory gap-4 overflow-x-auto rounded-lg p-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden {{ $columns ?? 'auto-cols-[70%] min-[360px]:auto-cols-[46%] sm:auto-cols-[31%] lg:auto-cols-[23%]' }}">
        {{ $slot }}
    </ul>

    <button type="button" x-cloak x-show="hasPrevious || hasNext" :disabled="!hasPrevious"
        aria-label="Previous {{ $railLabel ?? 'items' }}" aria-controls="{{ $railId }}" @click="move(-1)"
        class="absolute left-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-border bg-white text-text shadow-sm hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary disabled:opacity-50 lg:-left-2">
        <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
    </button>
    <button type="button" x-cloak x-show="hasPrevious || hasNext" :disabled="!hasNext"
        aria-label="Next {{ $railLabel ?? 'items' }}" aria-controls="{{ $railId }}" @click="move(1)"
        class="absolute right-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-border bg-white text-text shadow-sm hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary disabled:opacity-50 lg:-right-2">
        <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
    </button>
</div>
