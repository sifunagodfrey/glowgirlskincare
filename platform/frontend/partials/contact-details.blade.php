<ul class="space-y-2.5">
    @foreach ($site['locations'] ?? [] as $location)
        <li class="flex items-start gap-2">
            <i class="fas fa-location-dot mt-1 text-sm" aria-hidden="true"></i>
            <div>
                @if ($showLocationLabels ?? true)
                    <span class="block font-semibold">{{ $location['label'] }}</span>
                @endif
                <span class="block whitespace-pre-line">{{ $location['address'] }}</span>
            </div>
        </li>
    @endforeach
    @if ($site['phone'])
        <li class="flex items-center gap-2">
            <i class="fas fa-phone text-sm" aria-hidden="true"></i>
            <span class="flex flex-wrap items-center gap-x-2">
                <a href="{{ $site['phone_href'] }}" class="transition hover:text-primary">{{ $site['phone'] }}</a>
                @if (!empty($site['phone_alt']))
                    <span aria-hidden="true">|</span>
                    <a href="{{ $site['phone_alt_href'] }}" class="transition hover:text-primary">{{ $site['phone_alt'] }}</a>
                @endif
            </span>
        </li>
    @endif
    @if (($showWhatsApp ?? true) && $site['whatsapp_url'])
        <li class="flex items-center gap-2">
            <i class="fab fa-whatsapp text-sm" aria-hidden="true"></i>
            <a href="{{ $site['whatsapp_url'] }}" target="_blank" rel="noopener"
                aria-label="Chat with us on WhatsApp"
                class="transition hover:text-primary">{{ $site['whatsapp_display'] ?? $site['whatsapp'] }}</a>
        </li>
    @endif
    @if ($site['email'])
        <li class="flex items-start gap-2">
            <i class="fas fa-envelope mt-1 text-sm" aria-hidden="true"></i>
            <a href="mailto:{{ $site['email'] }}" class="min-w-0 break-words transition hover:text-primary">{{ $site['email'] }}</a>
        </li>
    @endif
</ul>
