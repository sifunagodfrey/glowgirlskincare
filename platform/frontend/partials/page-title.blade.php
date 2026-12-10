<section class="relative flex min-h-[145px] items-center overflow-hidden bg-[#513d2d] py-7 text-white sm:min-h-[180px] lg:min-h-[225px]">
    @include('frontend.partials.page-title-bg', ['assetName' => $assetName ?? null, 'image' => $image ?? null])
    <div class="relative mx-auto w-full max-w-7xl px-5 text-center sm:px-8">
        <h1 class="text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl" @if (! empty($alpineTitle)) x-text="{{ $alpineTitle }}" @endif>
            {{ $title }}
        </h1>
        @if (filled($subtitle ?? null))
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-white sm:text-base">{{ $subtitle }}</p>
        @endif
    </div>
</section>
