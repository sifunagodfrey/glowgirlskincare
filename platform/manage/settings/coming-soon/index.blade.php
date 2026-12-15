{{-- -------------------
     Admin Coming Soon Settings
     Switch the storefront to a "coming soon" page, set the launch date and time,
     and edit the wording. Admins can still use the admin panel and (signed in, or
     through the preview link) browse the storefront.
------------------- --}}
@extends('manage.layouts.app')

@section('title', 'Coming Soon')
@section('meta-description', 'Switch the Glowgirl Skincare Kenya storefront to a coming soon page and set the launch date.')

@section('content')
    {{-- ---------------
    -- Breadcrumb
    -- --------------- --}}
    <div class="mb-6">
        <nav class="text-sm text-muted mb-4" aria-label="Breadcrumb">
            <ol class="inline-flex items-center gap-2">
                <li><a href="{{ route('manage.dashboard.index') }}" class="hover:text-primary">Dashboard</a></li>
                <li>/</li>
                <li><a href="{{ route('manage.settings.contact.index') }}" class="hover:text-primary">Settings</a></li>
                <li>/</li>
                <li class="text-black font-semibold">Coming Soon</li>
            </ol>
        </nav>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-black">Coming Soon</h1>
            @if ($active)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700">
                    <span class="h-2 w-2 rounded-full bg-red-500"></span> ON - store is hidden from visitors
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span> OFF - store is open
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-muted">While Coming Soon is on, every storefront page shows the Coming Soon page. The admin panel keeps working, and so do payment callbacks.</p>
    </div>

    {{-- ---------------
    -- Alerts
    -- --------------- --}}
    @if (session('success'))
        <div class="mb-6 rounded-[12px] border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-[12px] border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('manage.settings.coming-soon.update') }}">
        @csrf

        {{-- ---------------
        -- Switch + launch time
        -- --------------- --}}
        <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mb-6">
            <h2 class="text-lg font-semibold text-black mb-4">Status and launch time</h2>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="coming_soon_enabled" value="1" @checked(old('coming_soon_enabled', $settings['enabled'] ? '1' : '0') == '1')
                    class="mt-1 h-5 w-5 rounded border-border text-primary focus:ring-primary">
                <span>
                    <span class="block text-sm font-semibold text-black">Turn Coming Soon on</span>
                    <span class="block text-xs text-muted">Visitors see the Coming Soon page instead of the store. Untick and save to open the store.</span>
                </span>
            </label>

            <div class="mt-6 max-w-sm">
                <label for="coming_soon_launch_at" class="mb-1 block text-sm font-medium text-text">Launch date and time</label>
                <input type="datetime-local" id="coming_soon_launch_at" name="coming_soon_launch_at"
                    value="{{ old('coming_soon_launch_at', $settings['launch_at']?->format('Y-m-d\TH:i')) }}"
                    class="w-full rounded-lg border border-border bg-background px-4 py-2.5 text-sm focus:border-primary focus:ring-primary">
                <p class="mt-1 text-xs text-muted">
                    Shown as a countdown on the page. The store opens by itself at this time ({{ $timezone }} time).
                    Leave empty to keep Coming Soon on until you switch it off.
                </p>
            </div>
        </div>

        {{-- ---------------
        -- Wording
        -- --------------- --}}
        <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mb-6">
            <h2 class="text-lg font-semibold text-black mb-4">Page wording</h2>

            <div class="grid grid-cols-1 gap-5">
                <div>
                    <label for="coming_soon_title" class="mb-1 block text-sm font-medium text-text">Heading</label>
                    <input type="text" id="coming_soon_title" name="coming_soon_title" maxlength="120"
                        value="{{ old('coming_soon_title', $settings['title']) }}"
                        class="w-full rounded-lg border border-border bg-background px-4 py-2.5 text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label for="coming_soon_message" class="mb-1 block text-sm font-medium text-text">Message</label>
                    <textarea id="coming_soon_message" name="coming_soon_message" rows="4" maxlength="600"
                        class="w-full rounded-lg border border-border bg-background px-4 py-2.5 text-sm focus:border-primary focus:ring-primary">{{ old('coming_soon_message', $settings['message']) }}</textarea>
                    <p class="mt-1 text-xs text-muted">Visitors can also leave their email on the page to be told when you open. Your WhatsApp, phone and social links come from Contact &amp; Social settings.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                class="rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">
                Save changes
            </button>
        </div>
    </form>

    {{-- ---------------
    -- Preview link
    -- --------------- --}}
    <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mt-8" x-data="{ copied: false }">
        <h2 class="text-lg font-semibold text-black mb-1">Preview link for the team</h2>
        <p class="text-sm text-muted mb-4">
            Signed-in admins can already browse the storefront. Anyone else you share this private link with (it is remembered for 7 days) can see the real store while Coming Soon is on. Treat it like a password.
        </p>

        <div class="flex flex-col gap-2 sm:flex-row">
            <input type="text" readonly value="{{ $previewUrl }}" id="coming-soon-preview-url" onclick="this.select()"
                class="w-full rounded-lg border border-border bg-gray-50 px-4 py-2.5 text-sm">
            <button type="button"
                @click="navigator.clipboard.writeText(document.getElementById('coming-soon-preview-url').value); copied = true; setTimeout(() => copied = false, 2000)"
                class="shrink-0 rounded-lg border border-border px-5 py-2.5 text-sm font-semibold hover:bg-gray-50">
                <span x-show="!copied">Copy link</span><span x-show="copied" x-cloak>Copied</span>
            </button>
        </div>

        <form method="POST" action="{{ route('manage.settings.coming-soon.preview-key') }}" class="mt-4"
            onsubmit="return confirm('Create a new preview link? The current one will stop working.');">
            @csrf
            <button type="submit" class="text-sm font-medium text-primary hover:underline">Create a new preview link</button>
        </form>
    </div>
@endsection
