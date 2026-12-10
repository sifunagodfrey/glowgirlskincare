@if ($purposeOptions->isNotEmpty())
    @php
        $retained = \Illuminate\Support\Arr::dot(request()->except(['purpose', 'page', 'ajax']));
    @endphp
    <form action="{{ $purposeAction }}" method="GET" class="mb-5 rounded-xl border border-border bg-secondary-light p-4">
        @foreach ($retained as $key => $value)
            @php
                $segments = explode('.', $key);
                $inputName = array_shift($segments) . implode('', array_map(fn ($part) => '[' . $part . ']', $segments));
            @endphp
            @if (is_scalar($value))
                <input type="hidden" name="{{ $inputName }}" value="{{ $value }}">
            @endif
        @endforeach
        <fieldset>
            <legend class="mb-2 text-sm font-bold text-text">Shop by Purpose</legend>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                @foreach ($purposeOptions as $purpose)
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-text">
                        <input type="checkbox" name="purpose[]" value="{{ $purpose->slug }}" class="rounded border-border text-text"
                            @checked(in_array($purpose->slug, $selectedPurposes, true))>
                        {{ $purpose->name }}
                    </label>
                @endforeach
                <button type="submit" class="rounded-full bg-text px-4 py-2 text-xs font-semibold text-white">Apply</button>
            </div>
        </fieldset>
    </form>
@endif
