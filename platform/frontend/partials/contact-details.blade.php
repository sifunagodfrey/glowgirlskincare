<ul class="space-y-2.5">
    @foreach ($site['locations'] ?? [] as $location)
        <li class="flex items-start gap-2">
            <i class="fas fa-location-dot mt-1 text-sm" aria-hidden="true"></i>
            <div>
                <span class="block font-semibold">{{ $location['label'] }}</span>
                <span class="block whitespace-pre-line">{{ $location['address'] }}</span>
            </div>
        </li>
    @endforeach
    @if ($site['phone'])
        <li class="flex items-center gap-2">
            <i class="fas fa-phone text-sm" aria-hidden="true"></i>
            <a href="{{ $site['phone_href'] }}" class="transition hover:text-primary">{{ $site['phone'] }}</a>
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
