@php
    $couple = config('wedding.groom_name').' & '.config('wedding.bride_name');
    $pinLength = strlen((string) config('wedding.album_pin'));
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#fcf0f2">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Nhập mã để xem ảnh cưới | {{ $couple }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Be+Vietnam+Pro:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --ivory: #fffafb; --paper: #fcf0f2; --blush: #f8e1e6;
            --ink: #3d2a30; --ink-soft: #6f5960; --muted: #a58f95;
            --rose: #c07a86; --rose-deep: #a35d6a; --line: rgba(192, 122, 134, .3);
            --ok: #5f9b74;
            --serif: 'Cormorant Garamond', 'Times New Roman', serif;
            --sans: 'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', sans-serif;
            --ease: cubic-bezier(.22, .61, .36, 1);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body { height: 100%; }
        body {
            margin: 0; display: grid; place-items: center; padding: 24px 16px;
            background: radial-gradient(120% 70% at 50% 0%, var(--blush), transparent 70%), var(--ivory);
            color: var(--ink); font: 300 15px/1.6 var(--sans);
            -webkit-font-smoothing: antialiased; font-variant-numeric: lining-nums;
            user-select: none; -webkit-user-select: none;
        }
        .card { width: 100%; max-width: 340px; text-align: center; animation: rise .7s var(--ease) both; }
        .lock {
            width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 50%;
            display: grid; place-items: center; color: var(--rose-deep);
            background: #fff; border: 1px solid var(--line);
            box-shadow: 0 10px 30px -16px rgba(163, 93, 106, .6);
            transition: color .3s, border-color .3s;
        }
        .lock svg { width: 24px; height: 24px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
        .kicker { margin: 0; font-size: 11px; letter-spacing: .3em; text-transform: uppercase; color: var(--rose-deep); }
        h1 { margin: 4px 0 2px; font: 400 40px/1.1 var(--serif); }
        .names { margin: 0; font: italic 400 19px/1.3 var(--serif); color: var(--rose-deep); }
        .hint { margin: 14px 0 0; font-size: 13px; color: var(--ink-soft); min-height: 21px; transition: color .2s; }
        .hint.is-error { color: #b4434f; }

        .dots { display: flex; justify-content: center; gap: 16px; margin: 22px 0 26px; }
        .dot {
            width: 14px; height: 14px; border-radius: 50%;
            border: 1.5px solid var(--rose); background: transparent;
            transition: background .15s, transform .15s var(--ease), border-color .2s;
        }
        .dot.is-filled { background: var(--rose-deep); border-color: var(--rose-deep); transform: scale(1.12); }
        .dots.is-ok .dot { background: var(--ok); border-color: var(--ok); }
        .dots.is-error { animation: shake .45s; }
        .dots.is-error .dot { border-color: #b4434f; background: #b4434f; }

        .pad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px 18px; max-width: 290px; margin: 0 auto; }
        .key {
            aspect-ratio: 1; width: 100%; max-width: 78px; justify-self: center;
            border-radius: 50%; border: 1px solid var(--line); background: #fff; color: var(--ink);
            font: 400 30px/1 var(--serif); cursor: pointer;
            box-shadow: 0 6px 16px -12px rgba(61, 42, 48, .5);
            transition: background .12s, transform .12s var(--ease), color .12s;
            touch-action: manipulation;
        }
        .key:active, .key.is-pressed { background: var(--rose-deep); color: #fff; transform: scale(.92); }
        .key:disabled { opacity: .5; cursor: default; }
        .key-ghost { border-color: transparent; background: transparent; box-shadow: none; font: 400 13px/1 var(--sans); color: var(--ink-soft); }
        .key-ghost:active, .key-ghost.is-pressed { background: var(--paper); color: var(--rose-deep); }
        .key-ghost svg { width: 26px; height: 26px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }

        .back { display: inline-block; margin-top: 26px; font-size: 13px; color: var(--muted); text-decoration: none; }
        .back:hover { color: var(--rose-deep); }

        @keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-10px); } 40% { transform: translateX(9px); }
            60% { transform: translateX(-6px); } 80% { transform: translateX(4px); }
        }
        @media (max-height: 640px) { h1 { font-size: 32px; } .dots { margin: 14px 0 18px; } .pad { gap: 10px 16px; } .key { max-width: 66px; font-size: 26px; } }
    </style>
</head>
<body>
<main class="card">
    <div class="lock" id="lock" aria-hidden="true">
        <svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
    </div>
    <p class="kicker">Our wedding album</p>
    <h1>Ảnh Cưới</h1>
    <p class="names">{{ $couple }}</p>
    <p class="hint {{ session('album_pin_error') ? 'is-error' : '' }}" id="hint" role="status" aria-live="polite">
        {{ session('album_pin_error') ? 'Mã chưa đúng, bạn thử lại nhé.' : 'Nhập mã để xem album' }}
    </p>

    {{-- Plain form = fallback when JavaScript is off; the keypad posts with fetch(). --}}
    <form method="post" action="{{ route('anh-cuoi.unlock') }}" id="pinForm">
        @csrf
        <input type="hidden" name="to" value="{{ request()->fullUrl() }}">
        <noscript>
            <input type="password" name="pin" inputmode="numeric" pattern="[0-9]*" autocomplete="off" style="font-size:20px;padding:8px;width:140px;text-align:center">
            <button type="submit">Mở</button>
        </noscript>
    </form>

    <div class="dots" id="dots" aria-hidden="true">
        @for($i = 0; $i < $pinLength; $i++)<span class="dot"></span>@endfor
    </div>

    <div class="pad" id="pad" role="group" aria-label="Bàn phím số">
        @foreach([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
            <button type="button" class="key" data-key="{{ $digit }}">{{ $digit }}</button>
        @endforeach
        <button type="button" class="key key-ghost" data-key="clear">Xoá hết</button>
        <button type="button" class="key" data-key="0">0</button>
        <button type="button" class="key key-ghost" data-key="back" aria-label="Xoá một số">
            <svg viewBox="0 0 24 24"><path d="M21 5H9l-6 7 6 7h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1z"/><path d="M17 9l-6 6M11 9l6 6"/></svg>
        </button>
    </div>

    <a href="{{ route('home') }}" class="back">← Về trang thiệp cưới</a>
</main>

<script>
(function () {
    const LENGTH = {{ $pinLength }};
    const form = document.getElementById('pinForm');
    const dots = document.getElementById('dots');
    const dotEls = Array.from(dots.children);
    const hint = document.getElementById('hint');
    const keys = Array.from(document.querySelectorAll('.key'));
    let pin = '';
    let busy = false;

    function render() {
        dotEls.forEach((d, i) => d.classList.toggle('is-filled', i < pin.length));
    }

    function say(text, error) {
        hint.textContent = text;
        hint.classList.toggle('is-error', !!error);
    }

    function setBusy(on) {
        busy = on;
        keys.forEach(k => k.disabled = on);
    }

    async function submit() {
        setBusy(true);
        say('Đang kiểm tra…');
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ pin: pin, to: form.elements.to.value }),
                credentials: 'same-origin',
            });
            if (res.status === 429) {
                fail('Bạn nhập sai nhiều lần, vui lòng đợi 1 phút rồi thử lại.');
                return;
            }
            if (res.status === 419) { location.reload(); return; } // CSRF token expired
            const data = await res.json();
            if (data.ok) {
                dots.classList.add('is-ok');
                document.getElementById('lock').style.color = 'var(--ok)';
                say('Mở khoá thành công!');
                if (navigator.vibrate) navigator.vibrate(30);
                setTimeout(() => location.replace(data.redirect || location.href), 350);
            } else {
                fail('Mã chưa đúng, bạn thử lại nhé.');
            }
        } catch (e) {
            fail('Không kết nối được, bạn thử lại nhé.');
        }
    }

    function fail(text) {
        say(text, true);
        dots.classList.remove('is-error');
        void dots.offsetWidth;
        dots.classList.add('is-error');
        if (navigator.vibrate) navigator.vibrate([60, 40, 60]);
        setTimeout(() => {
            dots.classList.remove('is-error');
            pin = '';
            render();
            setBusy(false);
        }, 500);
    }

    function press(key) {
        if (busy) return;
        if (key === 'back') pin = pin.slice(0, -1);
        else if (key === 'clear') pin = '';
        else if (/^\d$/.test(key) && pin.length < LENGTH) pin += key;
        else return;
        if (hint.classList.contains('is-error')) say('Nhập mã để xem album');
        render();
        if (pin.length === LENGTH) setTimeout(submit, 120);
    }

    document.getElementById('pad').addEventListener('click', e => {
        const k = e.target.closest('.key');
        if (k) press(k.dataset.key);
    });

    // Physical keyboard: digits, Backspace, Escape.
    document.addEventListener('keydown', e => {
        let key = null;
        if (/^\d$/.test(e.key)) key = e.key;
        else if (e.key === 'Backspace') key = 'back';
        else if (e.key === 'Escape') key = 'clear';
        if (!key) return;
        e.preventDefault();
        const btn = document.querySelector('.key[data-key="' + key + '"]');
        if (btn) { btn.classList.add('is-pressed'); setTimeout(() => btn.classList.remove('is-pressed'), 120); }
        press(key);
    });
})();
</script>
</body>
</html>
