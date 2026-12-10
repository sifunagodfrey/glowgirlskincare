<div class="border-b border-border bg-[color:var(--topbar-background-color)] text-sm text-[color:var(--topbar-foreground-color)]">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-2.5">
        <p class="font-medium">{{ $branding['site_name'] ?? 'Glowgirl Skincare Kenya' }}</p>
        <nav aria-label="Customer support" class="flex flex-wrap items-center gap-x-5 gap-y-2">
            @if ($site['phone'] ?? null)
                <a href="{{ $site['phone_href'] }}" class="hover:underline">{{ $site['phone'] }}</a>
            @endif
            @if ($site['whatsapp_url'] ?? null)
                <a href="{{ $site['whatsapp_url'] }}" class="hover:underline">WhatsApp</a>
            @endif
            <a href="{{ route('frontend.contact') }}" class="hover:underline">Contact Us</a>
        </nav>
    </div>
</div>
