@if ($productVideos->isNotEmpty())
    <section class="mt-12" aria-labelledby="product-videos-heading">
        <h2 id="product-videos-heading" class="mb-4 text-2xl font-bold text-text">Product Videos</h2>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($productVideos as $video)
                <details class="rounded-xl border border-border bg-white p-4">
                    <summary class="cursor-pointer font-semibold">{{ $video['caption'] ?: 'Watch product video' }}</summary>
                    @if ($video['youtube'])
                        <iframe src="{{ $video['url'] }}" title="{{ $video['caption'] ?: $product->name . ' video' }}"
                            loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"
                            class="mt-3 aspect-video w-full rounded-lg border-0"></iframe>
                    @else
                        <video src="{{ $video['url'] }}" controls preload="none" playsinline
                            class="mt-3 aspect-video w-full rounded-lg bg-black"></video>
                    @endif
                </details>
            @endforeach
        </div>
    </section>
@endif
