@php
    $weddingDate = \Illuminate\Support\Carbon::parse(config('wedding.wedding_date'));
    $couple = config('wedding.groom_name').' & '.config('wedding.bride_name');
    $current = $photos->currentPage();
    $last = $photos->lastPage();
    // Numbered pager window: first, last, and two pages either side of the current one.
    $pages = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 2)->values();
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Album ảnh cưới {{ $couple }} — {{ $total }} khoảnh khắc đáng nhớ.">
    <meta name="theme-color" content="#fcf0f2">
    <title>{{ $cat !== '' ? $tabs[$cat]['name'] : 'Ảnh cưới' }}{{ $current > 1 ? ' — Trang '.$current : '' }} | {{ $couple }}</title>
    @if($photos->previousPageUrl())<link rel="prev" href="{{ $photos->previousPageUrl() }}">@endif
    @if($photos->nextPageUrl())<link rel="next" href="{{ $photos->nextPageUrl() }}">@endif
    @if(count($photos->items()))<link rel="preload" as="image" href="{{ $photos->items()[0]['url'] }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Be+Vietnam+Pro:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/anh-cuoi.css?v=5">
</head>
<body>

{{-- ============ TOP BAR ============ --}}
<header class="topbar" id="topbar">
    <a href="{{ route('home') }}" class="topbar-back" aria-label="Về trang thiệp cưới">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        <span>Thiệp cưới</span>
    </a>
    <p class="topbar-title">{{ config('wedding.groom_initial') }} <em>&</em> {{ config('wedding.bride_initial') }}</p>
    <p class="topbar-count"><span id="loadedCount">{{ $offset + count($photos->items()) }}</span> / {{ $total }}</p>
</header>

{{-- ============ HERO ============ --}}
<section class="hero">
    <p class="kicker">Our wedding album</p>
    <h1 class="hero-title">Ảnh Cưới</h1>
    <p class="hero-names">{{ $couple }}</p>
    <div class="hero-meta">
        <span>{{ $weddingDate->format('d · m · Y') }}</span>
        <i aria-hidden="true"></i>
        <span>{{ $total }} khoảnh khắc</span>
    </div>
    <p class="hero-hint">Chạm vào ảnh để xem lớn · vuốt hoặc dùng phím ← → để chuyển ảnh</p>
</section>

{{-- ============ CATEGORY TABS ============ --}}
@if(count($tabs) > 1)
<nav class="tabs" id="tabs" aria-label="Lọc theo chủ đề">
    <div class="tabs-track" style="--cols: {{ (int) ceil(count($tabs) / 2) }}">
        @foreach($tabs as $slug => $tab)
            <a href="{{ route('anh-cuoi', $slug !== '' ? ['cat' => $slug] : []) }}" class="tab {{ $slug === $cat ? 'is-active' : '' }}" @if($slug === $cat) aria-current="page" @endif>
                {{ $tab['name'] }} <span class="tab-count">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
@endif

{{-- ============ GRID ============ --}}
<main class="album">
    @if($total === 0)
        <p class="empty">Album đang được cập nhật, bạn quay lại sau nhé.</p>
    @else
        <div class="grid" id="grid" data-next="{{ $photos->nextPageUrl() ? $photos->nextPageUrl().'&format=json' : '' }}">
            @foreach($photos->items() as $i => $photo)
                @php $n = $offset + $i + 1; @endphp
                <a href="{{ $photo['url'] }}" class="tile {{ in_array($i, [0, 11]) ? 'tile-big' : '' }}" data-index="{{ $n - 1 }}" style="--d: {{ $i % 10 }}" aria-label="Xem ảnh {{ $n }}">
                    <img src="{{ $photo['url'] }}" alt="Ảnh cưới {{ $n }}" loading="{{ $i < 4 ? 'eager' : 'lazy' }}" decoding="async">
                    <span class="tile-no">{{ str_pad($n, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="tile-zoom" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="more" id="more" @unless($photos->hasMorePages()) hidden @endunless>
            <button type="button" class="btn" id="moreBtn">
                <span class="btn-label">Xem thêm 20 ảnh</span>
                <span class="spinner" aria-hidden="true"></span>
            </button>
            <p class="more-hint">Cuộn xuống để tự động tải thêm</p>
        </div>
        <p class="the-end" id="theEnd" @if($photos->hasMorePages()) hidden @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-9.3-8.8C1.1 7.9 2.6 4.5 6 4.5c2 0 3.3 1 4.1 2.2h3.8C14.7 5.5 16 4.5 18 4.5c3.4 0 4.9 3.4 3.3 6.7C19 15.6 12 20 12 20z"/></svg>
            Bạn đã xem hết {{ $total }} ảnh{{ $cat !== '' ? ' «'.$tabs[$cat]['name'].'»' : '' }}. Cảm ơn bạn!
        </p>

        @if($last > 1)
        <nav class="pager" aria-label="Phân trang">
            <a class="pager-arrow" href="{{ $photos->previousPageUrl() ?? '#' }}" @unless($photos->previousPageUrl()) aria-disabled="true" @endunless aria-label="Trang trước">‹</a>
            @foreach($pages as $k => $p)
                @if($k > 0 && $p - $pages[$k - 1] > 1)<span class="pager-gap">…</span>@endif
                <a href="{{ $photos->url($p) }}" class="pager-page {{ $p === $current ? 'is-current' : '' }}" @if($p === $current) aria-current="page" @endif>{{ $p }}</a>
            @endforeach
            <a class="pager-arrow" href="{{ $photos->nextPageUrl() ?? '#' }}" @unless($photos->nextPageUrl()) aria-disabled="true" @endunless aria-label="Trang sau">›</a>
            <form class="pager-jump" method="get" action="{{ route('anh-cuoi') }}">
                <label for="jump">Đến trang</label>
                @if($cat !== '')<input type="hidden" name="cat" value="{{ $cat }}">@endif
                <input id="jump" type="number" name="page" min="1" max="{{ $last }}" value="{{ $current }}" inputmode="numeric">
                <span>/ {{ $last }}</span>
            </form>
        </nav>
        @endif
    @endif
</main>

<footer class="footer">
    <p class="footer-thanks">Thank you</p>
    <p>{{ $couple }} · {{ $weddingDate->format('d.m.Y') }}</p>
</footer>

<button type="button" class="to-top" id="toTop" aria-label="Lên đầu trang">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg>
</button>

{{-- ============ LIGHTBOX ============ --}}
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh" hidden>
    <div class="lb-top">
        <p class="lb-counter" id="lbCounter"></p>
        <div class="lb-actions">
            <a class="lb-btn" id="lbOpen" href="#" target="_blank" rel="noopener" aria-label="Mở ảnh gốc">
                <svg viewBox="0 0 24 24"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
            </a>
            <button type="button" class="lb-btn" id="lbPlay" aria-label="Trình chiếu">
                <svg class="i-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                <svg class="i-pause" viewBox="0 0 24 24"><path d="M8 5v14M16 5v14"/></svg>
            </button>
            <button type="button" class="lb-btn" id="lbClose" aria-label="Đóng">
                <svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
    <div class="lb-stage" id="lbStage">
        <img id="lbImg" alt="">
        <span class="spinner lb-spinner" aria-hidden="true"></span>
    </div>
    <button type="button" class="lb-nav lb-prev" id="lbPrev" aria-label="Ảnh trước">
        <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
    </button>
    <button type="button" class="lb-nav lb-next" id="lbNext" aria-label="Ảnh sau">
        <svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg>
    </button>
    <div class="lb-progress"><span id="lbProgress"></span></div>
</div>

<script>
(function () {
    const TOTAL = {{ $total }};
    const grid = document.getElementById('grid');
    if (!grid) return;

    const moreBox = document.getElementById('more');
    const moreBtn = document.getElementById('moreBtn');
    const theEnd = document.getElementById('theEnd');
    const loadedCount = document.getElementById('loadedCount');
    let nextUrl = grid.dataset.next;
    let loading = false;

    // ----- Fade each photo in once it has loaded -----
    function watch(img) {
        const tile = img.closest('.tile');
        const done = () => tile.classList.add('is-loaded');
        const fail = () => tile.classList.add('is-loaded', 'is-broken');
        if (img.complete) { img.naturalWidth ? done() : fail(); }
        else { img.addEventListener('load', done, { once: true }); img.addEventListener('error', fail, { once: true }); }
    }
    grid.querySelectorAll('.tile img').forEach(watch);

    // ----- Load more (button + infinite scroll) -----
    function tileHtml(photo, n, i) {
        const no = String(n).padStart(3, '0');
        const big = (i === 0 || i === 11) ? ' tile-big' : '';
        return '<a href="' + photo.url + '" class="tile' + big + '" data-index="' + (n - 1) + '" style="--d:' + (i % 10) + '" aria-label="Xem ảnh ' + n + '">'
            + '<img src="' + photo.url + '" alt="Ảnh cưới ' + n + '" loading="lazy" decoding="async">'
            + '<span class="tile-no">' + no + '</span>'
            + '<span class="tile-zoom" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></span></a>';
    }

    async function loadMore() {
        if (loading || !nextUrl) return false;
        loading = true;
        moreBox.classList.add('is-loading');
        try {
            const res = await fetch(nextUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            const data = await res.json();
            const tpl = document.createElement('template');
            tpl.innerHTML = data.photos.map((p, i) => tileHtml(p, data.offset + i + 1, i)).join('');
            tpl.content.querySelectorAll('img').forEach(img => img.dataset.watch = '1');
            grid.appendChild(tpl.content);
            grid.querySelectorAll('img[data-watch]').forEach(img => { delete img.dataset.watch; watch(img); });

            nextUrl = data.next_page_url ? data.next_page_url + '&format=json' : '';
            loadedCount.textContent = data.offset + data.photos.length;
            const qs = new URLSearchParams(location.search);
            qs.set('page', data.page);
            history.replaceState(null, '', '?' + qs.toString());
            markPager(data.page);
            if (!nextUrl) { moreBox.hidden = true; theEnd.hidden = false; }
            return true;
        } catch (e) {
            moreBtn.querySelector('.btn-label').textContent = 'Tải lỗi — thử lại';
            return false;
        } finally {
            loading = false;
            moreBox.classList.remove('is-loading');
        }
    }

    function markPager(page) {
        document.querySelectorAll('.pager-page').forEach(a => {
            const on = Number(a.textContent) === page;
            a.classList.toggle('is-current', on);
            on ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current');
        });
        const jump = document.getElementById('jump');
        if (jump) jump.value = page;
    }

    moreBtn && moreBtn.addEventListener('click', () => {
        moreBtn.querySelector('.btn-label').textContent = 'Xem thêm 20 ảnh';
        loadMore();
    });
    if ('IntersectionObserver' in window && moreBox) {
        new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) loadMore();
        }, { rootMargin: '600px 0px' }).observe(moreBox);
    }

    // ----- Keep the active category tab visible on narrow screens -----
    const activeTab = document.querySelector('.tab.is-active');
    if (activeTab) {
        const track = activeTab.parentElement;
        track.scrollLeft = activeTab.offsetLeft - (track.clientWidth - activeTab.offsetWidth) / 2;
    }

    // ----- Top bar shadow + back-to-top -----
    const topbar = document.getElementById('topbar');
    const toTop = document.getElementById('toTop');
    const onScroll = () => {
        topbar.classList.toggle('is-scrolled', scrollY > 10);
        toTop.classList.toggle('is-visible', scrollY > 900);
    };
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    toTop.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));

    // ----- Lightbox -----
    const lb = document.getElementById('lightbox');
    const lbImg = document.getElementById('lbImg');
    const lbStage = document.getElementById('lbStage');
    const lbCounter = document.getElementById('lbCounter');
    const lbOpen = document.getElementById('lbOpen');
    const lbPlay = document.getElementById('lbPlay');
    const lbProgress = document.getElementById('lbProgress');
    let current = -1;
    let playTimer = null;
    const SLIDE_MS = 3500;

    const tileAt = idx => grid.querySelector('.tile[data-index="' + idx + '"]');

    function preload(idx) {
        const t = tileAt(idx);
        if (t) { const im = new Image(); im.src = t.getAttribute('href'); }
    }

    async function show(idx, dir) {
        let t = tileAt(idx);
        if (!t && idx > current && nextUrl) { await loadMore(); t = tileAt(idx); }
        if (!t) { if (playTimer) togglePlay(false); return; }

        current = idx;
        const url = t.getAttribute('href');
        lb.classList.add('is-loading');
        lbImg.classList.remove('is-in');
        lbImg.style.setProperty('--from', dir ? (dir > 0 ? '40px' : '-40px') : '0px');
        lbImg.onload = () => { lb.classList.remove('is-loading'); requestAnimationFrame(() => lbImg.classList.add('is-in')); };
        lbImg.src = url;
        lbImg.alt = 'Ảnh cưới ' + (idx + 1);
        lbOpen.href = url;
        lbCounter.textContent = (idx + 1) + ' / ' + TOTAL;
        document.getElementById('lbPrev').disabled = idx === 0;
        document.getElementById('lbNext').disabled = idx >= TOTAL - 1;
        preload(idx + 1); preload(idx - 1);
        if (playTimer) restartProgress();
    }

    function open(idx) {
        lb.hidden = false;
        document.body.classList.add('lb-open');
        requestAnimationFrame(() => lb.classList.add('is-open'));
        show(idx, 0);
    }

    function close() {
        togglePlay(false);
        lb.classList.remove('is-open');
        document.body.classList.remove('lb-open');
        setTimeout(() => { lb.hidden = true; lbImg.removeAttribute('src'); }, 250);
        const t = tileAt(current);
        if (t) { t.scrollIntoView({ block: 'center', behavior: 'smooth' }); t.focus({ preventScroll: true }); }
    }

    const next = () => show(current + 1, 1);
    const prev = () => current > 0 && show(current - 1, -1);

    function restartProgress() {
        lbProgress.style.transition = 'none';
        lbProgress.style.width = '0';
        requestAnimationFrame(() => requestAnimationFrame(() => {
            lbProgress.style.transition = 'width ' + SLIDE_MS + 'ms linear';
            lbProgress.style.width = '100%';
        }));
    }

    function togglePlay(force) {
        const on = force === undefined ? !playTimer : force;
        clearInterval(playTimer);
        playTimer = null;
        lb.classList.toggle('is-playing', on);
        if (on) { playTimer = setInterval(next, SLIDE_MS); restartProgress(); }
        else { lbProgress.style.transition = 'none'; lbProgress.style.width = '0'; }
    }

    grid.addEventListener('click', e => {
        const t = e.target.closest('.tile');
        if (!t || e.metaKey || e.ctrlKey) return;
        e.preventDefault();
        open(Number(t.dataset.index));
    });
    document.getElementById('lbClose').addEventListener('click', close);
    document.getElementById('lbNext').addEventListener('click', () => { togglePlay(false); next(); });
    document.getElementById('lbPrev').addEventListener('click', () => { togglePlay(false); prev(); });
    lbPlay.addEventListener('click', () => togglePlay());
    lbStage.addEventListener('click', e => { if (e.target === lbStage) close(); });

    document.addEventListener('keydown', e => {
        if (lb.hidden) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowRight') { togglePlay(false); next(); }
        else if (e.key === 'ArrowLeft') { togglePlay(false); prev(); }
        else if (e.key === ' ') { e.preventDefault(); togglePlay(); }
    });

    // Swipe left/right to change photo, swipe down to close.
    let sx = 0, sy = 0;
    lbStage.addEventListener('touchstart', e => { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
    lbStage.addEventListener('touchend', e => {
        const dx = e.changedTouches[0].clientX - sx;
        const dy = e.changedTouches[0].clientY - sy;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) { togglePlay(false); dx < 0 ? next() : prev(); }
        else if (dy > 90 && Math.abs(dy) > Math.abs(dx)) close();
    });
})();
</script>
</body>
</html>
