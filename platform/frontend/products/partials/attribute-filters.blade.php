{{-- -------------------
     Attribute filters (Memory, Storage, Color, ...)
     $attributeFilters is built in ProductController@index from the products
     in the current result set, so a group only shows when it can narrow
     something. Pass $mobile = true for the pill layout used in the drawer.
------------------- --}}
@php
    $mobile = $mobile ?? false;
    $attrToggleUrl = function (string $attrSlug, string $valueSlug) use ($selectedAttrs) {
        $next    = $selectedAttrs;
        $current = $next[$attrSlug] ?? [];
        if (in_array($valueSlug, $current, true)) {
            $current = array_values(array_diff($current, [$valueSlug]));
        } else {
            $current[] = $valueSlug;
        }
        if ($current === []) {
            unset($next[$attrSlug]);
        } else {
            $next[$attrSlug] = $current;
        }

        return route('frontend.products', array_merge(request()->except(['attr', 'page']), $next ? ['attr' => $next] : []));
    };
@endphp

@foreach ($attributeFilters as $group)
    @php
        $picked  = $selectedAttrs[$group['slug']] ?? [];
        $options = $group['values']->filter(fn ($v) => $v->products_count > 0 || in_array($v->slug, $picked, true));
    @endphp
    @continue($options->isEmpty())

    <div class="bg-white border border-border rounded-[12px] p-4" x-data="{ open: true }">
        <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-left">
            <h4 class="text-xs font-bold text-text uppercase tracking-wide">{{ $group['name'] }}</h4>
            <i class="fas fa-chevron-up text-[10px] text-muted transition-transform" :class="open ? '' : 'rotate-180'"></i>
        </button>

        @if ($mobile)
            <div x-show="open" class="mt-3 grid grid-cols-2 gap-2">
                @foreach ($options as $opt)
                    @php $on = in_array($opt->slug, $picked, true); @endphp
                    <a href="{{ $attrToggleUrl($group['slug'], $opt->slug) }}" rel="nofollow"
                       class="text-xs px-3 py-1.5 rounded-[12px] border transition text-center
                       {{ $on ? 'bg-primary text-white border-primary' : 'border-border text-gray-600 hover:border-primary hover:text-primary' }}">
                        {{ $opt->value }} <span class="opacity-70">({{ $opt->products_count }})</span>
                    </a>
                @endforeach
            </div>
        @else
            <div x-show="open" class="mt-3 space-y-2 max-h-52 overflow-y-auto pr-1">
                @foreach ($options as $opt)
                    @php $on = in_array($opt->slug, $picked, true); @endphp
                    <a href="{{ $attrToggleUrl($group['slug'], $opt->slug) }}" rel="nofollow"
                       class="flex items-center justify-between gap-2 group cursor-pointer">
                        <div class="flex items-center gap-2">
                            <span class="w-4 h-4 rounded flex-shrink-0 border-2 flex items-center justify-center transition
                                {{ $on ? 'bg-primary border-primary' : 'border-gray-300 group-hover:border-primary' }}">
                                @if ($on)
                                    <i class="fas fa-check text-white text-[8px]"></i>
                                @endif
                            </span>
                            <span class="text-xs text-gray-600 group-hover:text-primary transition leading-tight">{{ $opt->value }}</span>
                        </div>
                        <span class="text-[10px] text-muted flex-shrink-0">{{ $opt->products_count }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endforeach
