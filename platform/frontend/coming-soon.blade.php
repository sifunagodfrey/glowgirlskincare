{{-- -------------------
     Coming Soon page (standalone - does not use the storefront layout so it
     keeps working even if other storefront pieces fail). Styles are inline.
     Edited from Admin > Settings > Coming Soon.
------------------- --}}
@php
    $primary   = $branding['primary_color'] ?? '#B27A10';
    $secondary = $branding['secondary_color'] ?? '#F5E9D6';
    $dark      = $branding['tertiary_color'] ?? '#292218';
    $siteName  = $branding['site_name'] ?? config('app.name');
    $socials   = $site['socials'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, follow">
    <title>{{ $siteName }} | Coming Soon</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($message, 155) }}">
    <meta property="og:title" content="{{ $siteName }} | Coming Soon">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($message, 155) }}">
    <meta property="og:image" content="{{ $branding['share_image'] }}">
    <link rel="icon" href="{{ $branding['site_icon'] }}">

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        :root { --primary: {{ $primary }}; --secondary: {{ $secondary }}; --dark: {{ $dark }}; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--dark); background: var(--secondary);
            line-height: 1.5; -webkit-font-smoothing: antialiased;
        }
        .wrap { min-height: 100vh; display: grid; grid-template-columns: 1fr; }
        .photo { display: none; background: #e9dcc4 url('{{ \App\Models\Core\Setting::brandAsset('glowgirl-popup-portrait.webp') }}') center / cover no-repeat; }
        .panel { display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 3rem 1.5rem; }
        .inner { width: 100%; max-width: 34rem; }
        .logo { max-height: 56px; width: auto; margin: 0 auto 2rem; display: block; }
        .eyebrow { margin: 0 0 1rem; font-size: .75rem; font-weight: 700; letter-spacing: .28em; text-transform: uppercase; color: var(--primary); }
        h1 { margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: clamp(2rem, 6vw, 3.25rem); line-height: 1.1; }
        .message { margin: 1.25rem auto 0; max-width: 30rem; font-size: 1.05rem; opacity: .85; }

        .countdown { display: grid; grid-template-columns: repeat(4, 1fr); gap: .75rem; margin: 2rem auto 0; max-width: 26rem; }
        .unit { background: rgba(255,255,255,.7); border: 1px solid rgba(0,0,0,.06); border-radius: 14px; padding: .9rem .25rem; }
        .unit b { display: block; font-family: Georgia, serif; font-size: clamp(1.5rem, 6vw, 2.2rem); line-height: 1; }
        .unit span { display: block; margin-top: .35rem; font-size: .68rem; letter-spacing: .15em; text-transform: uppercase; opacity: .65; }
        .live { display: none; margin-top: 2rem; font-weight: 700; color: var(--primary); }

        form.notify { display: flex; gap: .5rem; margin: 2rem auto 0; max-width: 28rem; }
        form.notify input[type=email] { flex: 1; min-width: 0; padding: .85rem 1.1rem; border-radius: 999px; border: 1px solid rgba(0,0,0,.15); font-size: 1rem; background: #fff; }
        form.notify button { padding: .85rem 1.5rem; border: 0; border-radius: 999px; background: var(--primary); color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
        form.notify button:disabled { opacity: .6; cursor: default; }
        .fineprint { margin: .6rem 0 0; font-size: .75rem; opacity: .65; }
        .status { min-height: 1.4rem; margin: .6rem 0 0; font-size: .9rem; font-weight: 600; }
        .status.ok { color: #1a7f4b; } .status.err { color: #b42318; }

        .contact { display: flex; flex-wrap: wrap; justify-content: center; gap: .6rem 1.25rem; margin-top: 2rem; font-size: .95rem; }
        .contact a { color: var(--dark); text-decoration: none; font-weight: 600; border-bottom: 1px solid rgba(0,0,0,.25); }
        .contact a:hover { color: var(--primary); border-color: var(--primary); }
        footer { margin-top: 2.5rem; font-size: .78rem; opacity: .6; }

        @media (min-width: 900px) {
            .wrap { grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); }
            .photo { display: block; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <main class="panel">
        <div class="inner">
            <img class="logo" src="{{ $branding['logo_main'] }}" alt="{{ $siteName }}">

            <p class="eyebrow">Coming soon</p>
            <h1>{{ $title }}</h1>
            <p class="message">{{ $message }}</p>

            @if ($launchAt)
                <div class="countdown" id="countdown" data-launch="{{ $launchAt->toIso8601String() }}" aria-live="off">
                    <div class="unit"><b id="cd-d">0</b><span>Days</span></div>
                    <div class="unit"><b id="cd-h">0</b><span>Hours</span></div>
                    <div class="unit"><b id="cd-m">0</b><span>Minutes</span></div>
                    <div class="unit"><b id="cd-s">0</b><span>Seconds</span></div>
                </div>
                <p class="live" id="live">We are live! Opening the store...</p>
            @endif

            <form class="notify" id="notify" novalidate>
                <input type="email" name="email" id="notify-email" placeholder="Your email address" autocomplete="email" required aria-label="Your email address">
                <button type="submit" id="notify-btn">Notify me</button>
            </form>
            <p class="fineprint">By subscribing you agree to receive an email when we launch. You can unsubscribe at any time.</p>
            <p class="status" id="notify-status" role="status"></p>

            <div class="contact">
                @if (!empty($site['whatsapp_url']))
                    <a href="{{ $site['whatsapp_url'] }}" target="_blank" rel="noopener">WhatsApp {{ $site['whatsapp_display'] ?? '' }}</a>
                @endif
                @if (!empty($site['phone']))
                    <a href="{{ $site['phone_href'] }}">{{ $site['phone'] }}</a>
                @endif
                @foreach ($socials as $network => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener">{{ ucfirst($network) }}</a>
                @endforeach
            </div>

            <footer>&copy; {{ date('Y') }} {{ $siteName }}</footer>
        </div>
    </main>
    <div class="photo" aria-hidden="true"></div>
</div>

<script>
    // ---------------
    // Countdown (reloads when the launch time arrives so the store opens on its own)
    // ---------------
    (function () {
        var box = document.getElementById('countdown');
        if (!box) return;
        var target = new Date(box.getAttribute('data-launch')).getTime();
        var els = { d: document.getElementById('cd-d'), h: document.getElementById('cd-h'), m: document.getElementById('cd-m'), s: document.getElementById('cd-s') };
        function tick() {
            var left = Math.max(0, Math.floor((target - Date.now()) / 1000));
            els.d.textContent = Math.floor(left / 86400);
            els.h.textContent = String(Math.floor(left % 86400 / 3600)).padStart(2, '0');
            els.m.textContent = String(Math.floor(left % 3600 / 60)).padStart(2, '0');
            els.s.textContent = String(left % 60).padStart(2, '0');
            if (left === 0) {
                document.getElementById('live').style.display = 'block';
                setTimeout(function () { location.reload(); }, 2000);
                clearInterval(timer);
                setInterval(function () { location.reload(); }, 15000); // retry in case clocks differ slightly
            }
        }
        var timer = setInterval(tick, 1000);
        tick();
    })();

    // ---------------
    // "Notify me" email sign-up (uses the store's newsletter list)
    // ---------------
    (function () {
        var form = document.getElementById('notify');
        var status = document.getElementById('notify-status');
        var btn = document.getElementById('notify-btn');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var email = document.getElementById('notify-email').value.trim();
            status.className = 'status';
            if (!/^\S+@\S+\.\S+$/.test(email)) { status.textContent = 'Please enter a valid email address.'; status.className = 'status err'; return; }
            btn.disabled = true;
            fetch('{{ url('/newsletter/subscribe') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                           'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ email: email, source: 'footer', optin: 'yes' })
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
              .then(function (res) {
                  if (res.ok && res.j.success) { status.textContent = res.j.message; status.className = 'status ok'; form.reset(); }
                  else { status.textContent = (res.j.errors && res.j.errors.email && res.j.errors.email[0]) || res.j.message || 'Something went wrong. Please try again.'; status.className = 'status err'; }
              })
              .catch(function () { status.textContent = 'Something went wrong. Please try again.'; status.className = 'status err'; })
              .then(function () { btn.disabled = false; });
        });
    })();
</script>
</body>
</html>
