<section id="merchandisingCard" data-editor-card class="space-y-6 rounded-lg border border-border bg-white p-5">
    <h2 class="text-lg font-bold text-text">Purposes, Recommendations, and Video</h2>

    @if (! $merchandisingAvailable)
        <p class="text-sm text-muted">Run the product merchandising migration to enable these fields.</p>
    @else
        <input type="hidden" name="merchandising_present" value="1">
        @include('manage.products.partials.search-select', [
            'name' => 'purpose_ids', 'label' => 'Shop by Purpose', 'options' => $purposeOptions,
            'selected' => old('purpose_ids', old('merchandising_present') ? [] : $selectedPurposes),
            'placeholder' => 'Find a purpose',
        ])
        <div class="grid gap-5 lg:grid-cols-2">
            @include('manage.products.partials.search-select', [
                'name' => 'related_ids', 'label' => 'Related Products', 'options' => $productOptions,
                'selected' => old('related_ids', old('merchandising_present') ? [] : $selectedRelated),
                'placeholder' => 'Find a similar product',
            ])
            @include('manage.products.partials.search-select', [
                'name' => 'complementary_ids', 'label' => 'Complete the Set', 'options' => $productOptions,
                'selected' => old('complementary_ids', old('merchandising_present') ? [] : $selectedComplementary),
                'placeholder' => 'Find a complementary product',
            ])
        </div>
        <p class="text-xs text-muted">Select up to four products per list in the order they should appear. Only published products appear in the shop.</p>

        <fieldset class="space-y-3 border-t border-border pt-4">
            <legend class="px-1 font-semibold text-text">Product Videos</legend>
            @if ($savedVideos->isNotEmpty())
                <ul class="divide-y divide-border rounded border border-border">
                    @foreach ($savedVideos as $video)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-3 py-2 text-sm">
                            <span>{{ $video->caption ?: ($video->source === 'youtube' ? 'YouTube video' : basename((string) $video->file_path)) }}</span>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="remove_video_ids[]" value="{{ $video->id }}"
                                    @checked(in_array((string) $video->id, array_map('strval', (array) old('remove_video_ids', [])), true))>
                                Remove on save
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="text-sm text-muted">Add one video per save. Existing videos stay unless you mark them for removal.</p>
            <div class="grid gap-4 lg:grid-cols-2">
                <label class="block text-sm font-medium text-text">YouTube link
                    <input name="video_youtube_url" type="url" value="{{ old('video_youtube_url') }}"
                        placeholder="https://www.youtube.com/watch?v=…"
                        class="mt-1 block w-full rounded-lg border-border bg-background">
                </label>
                <label class="block text-sm font-medium text-text">Or upload MP4 or WebM
                    <input name="video_upload" type="file" accept="video/mp4,video/webm,.mp4,.webm"
                        class="mt-1 block w-full text-sm">
                    <span class="mt-1 block text-xs text-muted">Up to 50 MB, subject to your server's upload limit.</span>
                </label>
            </div>
            <label class="block text-sm font-medium text-text">Video caption
                <input name="video_caption" type="text" maxlength="255" value="{{ old('video_caption') }}"
                    class="mt-1 block w-full rounded-lg border-border bg-background">
            </label>
        </fieldset>
    @endif
</section>
