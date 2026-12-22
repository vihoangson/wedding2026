@php
    $weddingDate = \Illuminate\Support\Carbon::parse(config('wedding.wedding_date'));
    $couple = config('wedding.groom_name').' & '.config('wedding.bride_name');
    $current = $photos->currentPage();
    $last = $photos->lastPage();
    // Numbered pager window: first, last, and two pages either side of the current one.
    $tagChips = $tagCounts;
    if ($tag !== '' && ! isset($tagChips[$tag])) {
        $tagChips = [$tag => 0] + $tagChips;
    }
    $pages = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 2)->values();
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Album ảnh cưới {{ $couple }} — {{ $total }} khoảnh khắc đáng nhớ.">
    <meta name="theme-color" content="#fcf0f2">
    <title>{{ $tag !== '' ? '#'.$tag.' — ' : '' }}{{ $cat !== '' ? $tabs[$cat]['name'] : 'Ảnh cưới' }}{{ $current > 1 ? ' — Trang '.$current : '' }} | {{ $couple }}</title>
    @if($photos->previousPageUrl())<link rel="prev" href="{{ $photos->previousPageUrl() }}">@endif
    @if($photos->nextPageUrl())<link rel="next" href="{{ $photos->nextPageUrl() }}">@endif
    @if(count($photos->items()))<link rel="preload" as="image" href="{{ $photos->items()[0]['url'] }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Be+Vietnam+Pro:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/anh-cuoi.css?v=14">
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
    <p class="hero-hint">Chạm vào ảnh để xem lớn · chạm 2 lần để phóng to · vuốt hoặc dùng phím ← → để chuyển ảnh</p>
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

{{-- ============ TAG FILTER ============ --}}
@if($tagChips)
<nav class="tag-filter" aria-label="Lọc theo tag">
    <span class="tag-filter-label"><svg viewBox="0 0 24 24"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.4"/></svg> Tag</span>
    @foreach($tagChips as $name => $count)
        @php $on = mb_strtolower($name) === mb_strtolower($tag); @endphp
        <a href="{{ route('anh-cuoi', array_filter(['cat' => $cat, 'tag' => $on ? '' : $name], 'strlen')) }}" class="tag-chip {{ $on ? 'is-active' : '' }}" @if($on) aria-current="page" title="Bỏ lọc tag" @endif>
            {{ $name }} <span>{{ $on ? '✕' : $count }}</span>
        </a>
    @endforeach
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
                <a href="{{ $photo['url'] }}" class="tile {{ in_array($i, [0, 11]) ? 'tile-big' : '' }}" data-index="{{ $n - 1 }}" data-path="small/{{ $photo['name'] }}.{{ $photo['ext'] }}" @if($photo['star'] ?? false) data-star="1" @endif data-tags="{{ json_encode($photo['tags'] ?? [], JSON_UNESCAPED_UNICODE) }}" style="--d: {{ $i % 10 }}" aria-label="Xem ảnh {{ $n }}">
                    <img src="{{ $photo['url'] }}" alt="Ảnh cưới {{ $n }}" loading="{{ $i < 4 ? 'eager' : 'lazy' }}" decoding="async">
                    <span class="tile-no">{{ str_pad($n, 3, '0', STR_PAD_LEFT) }}</span>
                    @if($photo['star'] ?? false)<span class="tile-star" title="Nổi bật"><svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg></span>@endif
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
            Bạn đã xem hết {{ $total }} ảnh{{ $cat !== '' ? ' «'.$tabs[$cat]['name'].'»' : '' }}{{ $tag !== '' ? ' #'.$tag : '' }}. Cảm ơn bạn!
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
                @if($tag !== '')<input type="hidden" name="tag" value="{{ $tag }}">@endif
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
            <button type="button" class="lb-btn" id="lbTags" aria-label="Tag của ảnh" title="Tag của ảnh (phím T)" aria-expanded="false" aria-controls="lbTagPanel">
                <svg viewBox="0 0 24 24"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.4"/></svg>
                <span class="lb-badge" id="lbTagCount" hidden></span>
            </button>
            <button type="button" class="lb-btn" id="lbStar" aria-label="Đánh dấu nổi bật" title="Đánh dấu nổi bật (phím S)">
                <svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>
            </button>
            <button type="button" class="lb-btn" id="lbHide" aria-label="Ẩn ảnh này" title="Ẩn ảnh này (phím H)">
                <svg viewBox="0 0 24 24"><path d="M3 3l18 18"/><path d="M10.6 5.1A9.7 9.7 0 0 1 12 5c5 0 8.5 4.5 9.5 7a13 13 0 0 1-2.4 3.4M6.6 6.6C4.4 8 3 10.2 2.5 12c1 2.5 4.5 7 9.5 7 1.7 0 3.2-.5 4.5-1.2"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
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

    {{-- Tags of the open photo (toggled by the Tags button) --}}
    <div class="lb-tags" id="lbTagPanel" hidden>
        <div class="tag-box" id="tagBox">
            <input class="tag-input" id="tagInput" type="text" placeholder="Thêm tag…" list="tagList" maxlength="40" autocomplete="off" enterkeyhint="done" aria-label="Thêm tag">
        </div>
        <p class="tag-hint" id="tagHint">Gõ tag rồi Enter để thêm · bấm vào tag để lọc ảnh</p>
        <datalist id="tagList">
            @foreach($allTags as $name)<option value="{{ $name }}">@endforeach
        </datalist>
    </div>

    {{-- Hide / highlight photo: admin PIN, then confirm --}}
    <div class="hide-modal" id="hideModal" hidden>
        <div class="hide-card" role="dialog" aria-modal="true" aria-labelledby="hideTitle">
            <button type="button" class="hide-x" data-hide-cancel aria-label="Đóng">
                <svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>

            <div class="hide-step" data-step="pin">
                <div class="hide-icon" id="admIcon"><svg viewBox="0 0 24 24"><path d="M3 3l18 18"/><path d="M10.6 5.1A9.7 9.7 0 0 1 12 5c5 0 8.5 4.5 9.5 7a13 13 0 0 1-2.4 3.4M6.6 6.6C4.4 8 3 10.2 2.5 12c1 2.5 4.5 7 9.5 7 1.7 0 3.2-.5 4.5-1.2"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></div>
                <h3 id="hideTitle">Ẩn ảnh này</h3>
                <p class="hide-msg" id="hidePinMsg">Nhập mã quản trị để tiếp tục</p>
                <div class="hide-dots" id="hideDots" aria-hidden="true">
                    @for($i = 0; $i < strlen((string) config('wedding.album_admin_pin')); $i++)<span></span>@endfor
                </div>
                <div class="hide-pad" id="hidePad">
                    @foreach([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                        <button type="button" data-key="{{ $digit }}">{{ $digit }}</button>
                    @endforeach
                    <button type="button" class="ghost" data-key="clear">Xoá</button>
                    <button type="button" data-key="0">0</button>
                    <button type="button" class="ghost" data-key="back" aria-label="Xoá một số">
                        <svg viewBox="0 0 24 24"><path d="M21 5H9l-6 7 6 7h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1z"/><path d="M17 9l-6 6M11 9l6 6"/></svg>
                    </button>
                </div>
            </div>

            <div class="hide-step" data-step="confirm" hidden>
                <img class="hide-thumb" id="hideThumb" alt="">
                <h3><span id="admVerb">Ẩn ảnh</span> <span id="hideNo"></span>?</h3>
                <p class="hide-msg" id="hideConfirmMsg">Ảnh sẽ không còn hiện trong album với mọi người.</p>
                <div class="hide-actions">
                    <button type="button" class="hide-btn" data-hide-cancel>Huỷ</button>
                    <button type="button" class="hide-btn hide-btn-danger" id="hideConfirm">Ẩn ảnh</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let TOTAL = {{ $total }};
    let shift = 0; // photos hidden since load: the next page must start that many earlier
    const HIDE_URL = @json(route('anh-cuoi.hide'));
    const STAR_URL = @json(route('anh-cuoi.highlight'));
    const CAT = @json($cat);
    const TAGS_URL = @json(route('anh-cuoi.tags'));
    const ALBUM_URL = @json(route('anh-cuoi'));
    const TAG_SVG = '<svg viewBox="0 0 24 24"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.4"/></svg>';
    const X_SVG = '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const STAR_SVG = '<svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>';
    const HIDE_PIN_LENGTH = {{ strlen((string) config('wedding.album_admin_pin')) }};
    const CSRF = @json(csrf_token());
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
        return '<a href="' + photo.url + '" class="tile' + big + '" data-index="' + (n - 1) + '" data-path="small/' + photo.name + '.' + photo.ext + '"' + (photo.star ? ' data-star="1"' : '') + ' data-tags="' + esc(JSON.stringify(photo.tags || [])) + '" style="--d:' + (i % 10) + '" aria-label="Xem ảnh ' + n + '">'
            + '<img src="' + photo.url + '" alt="Ảnh cưới ' + n + '" loading="lazy" decoding="async">'
            + '<span class="tile-no">' + no + '</span>'
            + (photo.star ? '<span class="tile-star" title="Nổi bật">' + STAR_SVG + '</span>' : '')
            + '<span class="tile-zoom" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></span></a>';
    }

    async function loadMore() {
        if (loading || !nextUrl) return false;
        loading = true;
        moreBox.classList.add('is-loading');
        try {
            const res = await fetch(nextUrl + (shift ? '&shift=' + shift : ''), { headers: { 'Accept': 'application/json' } });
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
    const lbNextBtn = document.getElementById('lbNext');
    const lbPrevBtn = document.getElementById('lbPrev');
    let current = -1;
    let playTimer = null;
    const SLIDE_MS = 3500;

    const tileAt = idx => grid.querySelector('.tile[data-index="' + idx + '"]');

    // The big popup shows medium/medium_*.jpg (same bucket) instead of the grid's
    // small/small_*.jpg. If a medium file is missing, it falls back to the small one.
    const mediumFailed = new Set();
    const mediumUrl = url => url.replace(/\/small\/small_([^\/?#]+)$/, '/medium/medium_$1');
    const bigUrl = small => { const m = mediumUrl(small); return mediumFailed.has(m) ? small : m; };

    function preload(idx) {
        const t = tileAt(idx);
        if (t) { const im = new Image(); im.src = bigUrl(t.getAttribute('href')); }
    }

    let loadToken = 0, spinnerTimer = null;

    // Quick "pressed" pulse on the arrow button, also for keyboard and swipe.
    function pulse(btn) {
        btn.classList.remove('is-pressed');
        void btn.offsetWidth;
        btn.classList.add('is-pressed');
    }

    async function show(idx, dir) {
        let t = tileAt(idx);
        if (!t && idx > current && nextUrl) { await loadMore(); t = tileAt(idx); }
        if (!t) { if (playTimer) togglePlay(false); return; }

        current = idx;
        resetZoom(false);
        lbImg.classList.remove('no-anim'); // let the slide-out animate even right after a zoom
        const small = t.getAttribute('href');
        const url = bigUrl(small);
        const token = ++loadToken;

        // Instant feedback: the current photo glides out toward the move direction
        // and fades, while the next one loads. The new photo then slides in from the other side.
        clearTimeout(spinnerTimer);
        lbImg.style.setProperty('--from', dir ? (dir > 0 ? '56px' : '-56px') : '0px');
        lbImg.style.setProperty('--to', dir > 0 ? '-56px' : '56px');
        if (dir && lbImg.getAttribute('src')) {
            lbImg.classList.remove('is-in');
            lbImg.classList.add('is-leaving');
        }
        // Spinner only if loading is noticeably slow (no flash for cached photos).
        spinnerTimer = setTimeout(() => { if (token === loadToken) lb.classList.add('is-loading'); }, 180);

        const reveal = src => {
            if (token !== loadToken) return;
            clearTimeout(spinnerTimer);
            lb.classList.remove('is-loading');
            // Jump (without animating) to the start position on the incoming side, then slide in.
            lbImg.classList.add('no-trans');
            lbImg.classList.remove('is-leaving', 'is-in');
            lbImg.src = src;
            lbOpen.href = src;
            void lbImg.offsetWidth;
            lbImg.classList.remove('no-trans');
            requestAnimationFrame(() => lbImg.classList.add('is-in'));
        };
        const load = src => {
            const im = new Image();
            im.onload = () => reveal(src);
            im.onerror = () => {
                if (src !== small) { mediumFailed.add(src); load(small); }
                else reveal(small);
            };
            im.src = src;
        };
        load(url);

        lbImg.alt = 'Ảnh cưới ' + (idx + 1);
        lbCounter.textContent = (idx + 1) + ' / ' + TOTAL;
        markStar(!!t.dataset.star);
        renderTags();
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
        resetZoom(false);
        loadToken++; // drop any photo still loading
        clearTimeout(spinnerTimer);
        lb.classList.remove('is-loading');
        lb.classList.remove('is-open');
        document.body.classList.remove('lb-open');
        setTimeout(() => { lb.hidden = true; lbImg.removeAttribute('src'); }, 250);
        const t = tileAt(current);
        if (t) { t.scrollIntoView({ block: 'center', behavior: 'smooth' }); t.focus({ preventScroll: true }); }
    }

    const next = () => {
        if (current >= TOTAL - 1) { if (playTimer) togglePlay(false); return; }
        if (!playTimer) pulse(lbNextBtn);
        show(current + 1, 1);
    };
    const prev = () => { if (current > 0) { pulse(lbPrevBtn); show(current - 1, -1); } };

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
        if (lb.hidden || !hideModal.hidden) return;
        if (e.target.closest && e.target.closest('input, textarea')) return; // typing a tag
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowRight') { togglePlay(false); next(); }
        else if (e.key === 'ArrowLeft') { togglePlay(false); prev(); }
        else if (e.key === ' ') { e.preventDefault(); togglePlay(); }
        else if (e.ctrlKey || e.metaKey || e.altKey) return; // leave Ctrl+S, Ctrl+H… to the browser
        else if (e.key === 's' || e.key === 'S') { e.preventDefault(); openAdmin(tileAt(current) && tileAt(current).dataset.star ? 'unstar' : 'star'); }
        else if (e.key === 'h' || e.key === 'H') { e.preventDefault(); openAdmin('hide'); }
        else if (e.key === 't' || e.key === 'T') { e.preventDefault(); setTagsOpen(!tagsOpen, true); }
    });

    // ----- Admin actions (hide / highlight): admin PIN -> confirm -> save -----
    // A correct PIN opens an admin window on the server session (5 minutes by default,
    // renewed on every action, kept across reloads); inside it only the confirm step shows.
    const hideModal = document.getElementById('hideModal');
    const hideDots = Array.from(document.getElementById('hideDots').children);
    const hidePinMsg = document.getElementById('hidePinMsg');
    const hideConfirmBtn = document.getElementById('hideConfirm');
    const hideConfirmMsg = document.getElementById('hideConfirmMsg');
    const admIcon = document.getElementById('admIcon');
    const lbStar = document.getElementById('lbStar');
    const HIDE_ICON = admIcon.innerHTML;
    const ACTIONS = {
        hide: { url: HIDE_URL, icon: HIDE_ICON, title: 'Ẩn ảnh này', verb: 'Ẩn ảnh', btn: 'Ẩn ảnh', busy: 'Đang ẩn…',
            msg: 'Ảnh sẽ không còn hiện trong album với mọi người.', fail: 'Không ẩn được ảnh này, thử lại nhé.' },
        star: { url: STAR_URL, icon: STAR_SVG, star: true, on: true, title: 'Đánh dấu nổi bật', verb: 'Thêm vào Nổi bật ảnh', btn: '★ Nổi bật', busy: 'Đang lưu…',
            msg: 'Ảnh sẽ vào danh sách «Nổi bật» để lọc nhanh.', fail: 'Không lưu được, thử lại nhé.' },
        tags: { url: TAGS_URL, icon: TAG_SVG, title: 'Sửa tag' },
        unstar: { url: STAR_URL, icon: STAR_SVG, star: true, on: false, title: 'Bỏ nổi bật', verb: 'Bỏ nổi bật ảnh', btn: 'Bỏ nổi bật', busy: 'Đang lưu…',
            msg: 'Ảnh sẽ được gỡ khỏi danh sách «Nổi bật».', fail: 'Không lưu được, thử lại nhé.' },
    };
    let action = ACTIONS.hide, hidePin = '', hideBusy = false, hideIdx = -1, afterPin = null;
    let adminUntil = Date.now() + {{ (int) $adminSeconds }} * 1000 - 3000; // 3s margin for clock / latency
    const adminActive = () => Date.now() < adminUntil;
    const adminRenew = seconds => { if (seconds) adminUntil = Date.now() + seconds * 1000 - 3000; };

    function markStar(on) {
        lbStar.classList.toggle('is-on', on);
        const label = on ? 'Bỏ nổi bật' : 'Đánh dấu nổi bật';
        lbStar.title = label + ' (phím S)';
        lbStar.setAttribute('aria-label', label);
    }

    function hideStep(name) {
        hideModal.querySelectorAll('.hide-step').forEach(el => el.hidden = el.dataset.step !== name);
    }

    function hideRender() { hideDots.forEach((d, i) => d.classList.toggle('on', i < hidePin.length)); }

    function hideMsg(el, text, error) { el.textContent = text; el.classList.toggle('is-error', !!error); }

    function askPin(text, error) {
        hidePin = ''; hideBusy = false; hideRender();
        hideMsg(hidePinMsg, text || 'Nhập mã quản trị để tiếp tục', error);
        hideStep('pin');
    }

    function showConfirm() {
        const t = tileAt(hideIdx);
        document.getElementById('hideThumb').src = t ? t.querySelector('img').src : '';
        document.getElementById('hideNo').textContent = '#' + String(hideIdx + 1).padStart(3, '0');
        hideMsg(hideConfirmMsg, action.msg);
        hideConfirmBtn.textContent = action.btn;
        hideConfirmBtn.disabled = false;
        hideStep('confirm');
        hideBusy = false;
    }

    // `after`: run instead of the confirm step once the PIN is accepted (tags).
    function openAdmin(name, after) {
        if (current < 0 || !tileAt(current)) return;
        afterPin = after || null;
        if (document.activeElement && document.activeElement.blur) document.activeElement.blur(); // PIN digits must not go into the tag box
        togglePlay(false);
        action = ACTIONS[name];
        hideIdx = current;
        hideModal.classList.toggle('is-star', !!action.star);
        admIcon.innerHTML = action.icon;
        document.getElementById('hideTitle').textContent = action.title;
        document.getElementById('admVerb').textContent = action.verb;
        adminActive() && !afterPin ? showConfirm() : askPin();
        hideModal.hidden = false;
        requestAnimationFrame(() => hideModal.classList.add('is-open'));
    }

    function closeHide() {
        hideModal.classList.remove('is-open');
        setTimeout(() => { hideModal.hidden = true; }, 200);
    }

    const hideRequest = body => postJson(action.url, body);

    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(body),
            credentials: 'same-origin',
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        return { status: res.status, data: data };
    }

    function pinFail(text) {
        hideMsg(hidePinMsg, text, true);
        const box = document.getElementById('hideDots');
        box.classList.remove('shake'); void box.offsetWidth; box.classList.add('shake');
        if (navigator.vibrate) navigator.vibrate([60, 40, 60]);
        setTimeout(() => { hidePin = ''; hideRender(); hideBusy = false; }, 450);
    }

    async function checkPin() {
        hideBusy = true;
        hideMsg(hidePinMsg, 'Đang kiểm tra…');
        try {
            const r = await hideRequest({ pin: hidePin, check: true });
            if (r.status === 429) return pinFail('Sai nhiều lần, đợi 1 phút rồi thử lại.');
            if (!r.data.ok) return pinFail('Mã quản trị chưa đúng.');
            adminRenew(r.data.seconds);
            if (afterPin) { const run = afterPin; afterPin = null; closeHide(); run(); return; }
            showConfirm();
        } catch (e) {
            pinFail('Không kết nối được, thử lại nhé.');
        }
    }

    function hidePress(key) {
        if (hideBusy) return;
        if (key === 'back') hidePin = hidePin.slice(0, -1);
        else if (key === 'clear') hidePin = '';
        else if (/^\d$/.test(key) && hidePin.length < HIDE_PIN_LENGTH) hidePin += key;
        else return;
        if (hidePinMsg.classList.contains('is-error')) hideMsg(hidePinMsg, 'Nhập mã quản trị để tiếp tục');
        hideRender();
        if (hidePin.length === HIDE_PIN_LENGTH) setTimeout(checkPin, 120);
    }

    const starTabCount = () => document.querySelector('.tab[href*="cat=noi-bat"] .tab-count');
    function bumpStarTab(delta) {
        const c = starTabCount();
        if (c) c.textContent = Math.max(0, Number(c.textContent) + delta);
    }

    // Take the tile out of the grid and close the gap in numbering.
    function removeTile(idx) {
        const t = tileAt(idx);
        if (!t) return;
        t.remove();
        grid.querySelectorAll('.tile').forEach(el => {
            const i = Number(el.dataset.index);
            if (i > idx) {
                el.dataset.index = i - 1;
                el.setAttribute('aria-label', 'Xem ảnh ' + i);
                const no = el.querySelector('.tile-no');
                if (no) no.textContent = String(i).padStart(3, '0');
            }
        });
        TOTAL--;
        shift++;
        loadedCount.textContent = Math.max(0, Number(loadedCount.textContent) - 1);
        document.querySelectorAll('.topbar-count').forEach(el => el.lastChild.textContent = ' / ' + TOTAL);
        const activeCount = document.querySelector('.tab.is-active .tab-count');
        if (activeCount) activeCount.textContent = Math.max(0, Number(activeCount.textContent) - 1);
    }

    // Photo left this list: the next one slides into its spot (or the previous one at the end).
    function dropFromViewer(idx) {
        removeTile(idx);
        if (TOTAL === 0) { close(); return; }
        current = -1;
        show(Math.min(idx, TOTAL - 1), 1);
    }

    function setTileStar(t, on) {
        const badge = t.querySelector('.tile-star');
        if (on) {
            t.dataset.star = '1';
            if (!badge) t.querySelector('.tile-no').insertAdjacentHTML('afterend', '<span class="tile-star" title="Nổi bật">' + STAR_SVG + '</span>');
        } else {
            delete t.dataset.star;
            if (badge) badge.remove();
        }
    }

    hideConfirmBtn.addEventListener('click', async () => {
        const t = tileAt(hideIdx);
        if (!t || hideConfirmBtn.disabled) return;
        hideConfirmBtn.disabled = true;
        hideMsg(hideConfirmMsg, action.busy);
        try {
            const body = { pin: hidePin, path: t.dataset.path };
            if (action.star) body.on = action.on;
            const r = await hideRequest(body);
            if (r.status === 422 && r.data.error === 'pin') { adminUntil = 0; askPin('Hết phiên quản trị, nhập lại mã nhé.', true); return; }
            if (!r.data.ok) {
                hideMsg(hideConfirmMsg, r.status === 429 ? 'Thao tác quá nhanh, đợi 1 phút rồi thử lại.' : action.fail, true);
                hideConfirmBtn.disabled = false;
                return;
            }
            adminRenew(r.data.seconds);
            closeHide();
            if (!action.star) {
                if (t.dataset.star && CAT !== 'noi-bat') bumpStarTab(-1);
                dropFromViewer(hideIdx);
            } else if (!action.on && CAT === 'noi-bat') {
                dropFromViewer(hideIdx);
            } else {
                setTileStar(t, action.on);
                bumpStarTab(action.on ? 1 : -1);
                if (current === hideIdx) markStar(action.on);
                pulse(lbStar);
            }
        } catch (e) {
            hideMsg(hideConfirmMsg, 'Không kết nối được, thử lại nhé.', true);
            hideConfirmBtn.disabled = false;
        }
    });

    document.getElementById('lbHide').addEventListener('click', () => openAdmin('hide'));
    lbStar.addEventListener('click', () => openAdmin(lbStar.classList.contains('is-on') ? 'unstar' : 'star'));
    document.getElementById('hidePad').addEventListener('click', e => {
        const b = e.target.closest('button');
        if (b) hidePress(b.dataset.key);
    });
    hideModal.addEventListener('click', e => {
        if (e.target === hideModal || e.target.closest('[data-hide-cancel]')) closeHide();
    });
    document.addEventListener('keydown', e => {
        if (hideModal.hidden) return;
        if (e.key === 'Escape') { closeHide(); return; }
        const onPin = !hideModal.querySelector('[data-step="pin"]').hidden;
        if (!onPin) { if (e.key === 'Enter') hideConfirmBtn.click(); return; }
        if (/^\d$/.test(e.key)) hidePress(e.key);
        else if (e.key === 'Backspace') hidePress('back');
        else return;
        e.preventDefault();
    });

    // ----- Tags: panel toggled by the Tags button (or T); editing needs the admin PIN -----
    const lbTagsBtn = document.getElementById('lbTags');
    const tagPanel = document.getElementById('lbTagPanel');
    const tagBox = document.getElementById('tagBox');
    const tagInput = document.getElementById('tagInput');
    const tagHint = document.getElementById('tagHint');
    const tagList = document.getElementById('tagList');
    const tagCount = document.getElementById('lbTagCount');
    const TAG_HINT = tagHint.textContent;
    let tagsOpen = false, hintTimer = null;
    try { tagsOpen = localStorage.getItem('album-tags-open') === '1'; } catch (e) {}

    const tagsOf = t => { try { return JSON.parse(t.dataset.tags || '[]'); } catch (e) { return []; } };
    const cleanTag = s => s.replace(/[\s\u0000-\u001f]+/g, ' ').trim().replace(/^[#,\s]+|[,\s]+$/g, '').slice(0, 40);

    function tagHref(name) {
        const q = new URLSearchParams();
        if (CAT) q.set('cat', CAT);
        q.set('tag', name);
        return ALBUM_URL + '?' + q.toString();
    }

    function hint(text, error, keep) {
        clearTimeout(hintTimer);
        tagHint.textContent = text;
        tagHint.classList.toggle('is-error', !!error);
        if (!keep) hintTimer = setTimeout(() => hint(TAG_HINT, false, true), error ? 3500 : 1600);
    }

    // Leave room under the photo so the panel doesn't cover it.
    function fitStage() {
        const h = tagsOpen ? tagPanel.offsetHeight + 24 : 0;
        lbStage.style.paddingBottom = h ? h + 'px' : '';
        lb.style.setProperty('--tags-h', (h ? h - 24 : 0) + 'px');
        lb.classList.toggle('tags-open', tagsOpen);
    }

    function renderTags() {
        const t = tileAt(current);
        const tags = t ? tagsOf(t) : [];
        tagBox.querySelectorAll('.chip').forEach(c => c.remove());
        tagInput.insertAdjacentHTML('beforebegin', tags.map((name, i) =>
            '<span class="chip"><a href="' + esc(tagHref(name)) + '" title="Xem các ảnh có tag này">' + esc(name) + '</a>'
            + '<button type="button" class="chip-x" data-i="' + i + '" aria-label="Bỏ tag ' + esc(name) + '">' + X_SVG + '</button></span>'
        ).join(''));
        tagCount.textContent = tags.length;
        tagCount.hidden = !tags.length;
        if (tagsOpen) fitStage();
    }

    function setTagsOpen(on, focus) {
        tagsOpen = on;
        try { localStorage.setItem('album-tags-open', on ? '1' : '0'); } catch (e) {}
        tagPanel.hidden = !on;
        lbTagsBtn.classList.toggle('is-on', on);
        lbTagsBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
        fitStage();
        if (on && focus && matchMedia('(hover: hover)').matches) tagInput.focus();
        if (!on) tagInput.blur();
    }

    function setTileTags(t, tags) {
        t.dataset.tags = JSON.stringify(tags);
        if (t === tileAt(current)) renderTags();
    }

    async function saveTags(t, tags) {
        if (!adminActive()) {
            // Ask the PIN first, then save exactly this change.
            openAdmin('tags', () => saveTags(t, tags));
            return;
        }
        const prev = tagsOf(t);
        setTileTags(t, tags); // show it right away, undo if saving fails
        hint('Đang lưu…', false, true);
        try {
            const r = await postJson(TAGS_URL, { pin: hidePin, path: t.dataset.path, tags: tags });
            if (r.status === 422 && r.data.error === 'pin') {
                adminUntil = 0;
                setTileTags(t, prev);
                hint(TAG_HINT, false, true);
                openAdmin('tags', () => saveTags(t, tags));
                return;
            }
            if (!r.data.ok) {
                setTileTags(t, prev);
                hint(r.status === 429 ? 'Thao tác quá nhanh, đợi 1 phút rồi thử lại.' : 'Không lưu được tag, thử lại nhé.', true);
                return;
            }
            adminRenew(r.data.seconds);
            setTileTags(t, r.data.tags);
            tagList.innerHTML = (r.data.all || []).map(n => '<option value="' + esc(n) + '">').join('');
            hint('Đã lưu ✓');
        } catch (e) {
            setTileTags(t, prev);
            hint('Không kết nối được, thử lại nhé.', true);
        }
    }

    function addTags(raw) {
        const t = tileAt(current);
        if (!t) return;
        const tags = tagsOf(t);
        const have = new Set(tags.map(n => n.toLowerCase()));
        raw.split(',').map(cleanTag).forEach(n => {
            if (n && !have.has(n.toLowerCase())) { have.add(n.toLowerCase()); tags.push(n); }
        });
        tagInput.value = '';
        if (tags.length > 20) { hint('Tối đa 20 tag cho một ảnh.', true); return; }
        if (tags.length !== tagsOf(t).length) saveTags(t, tags);
    }

    lbTagsBtn.addEventListener('click', () => setTagsOpen(!tagsOpen, true));
    tagBox.addEventListener('click', e => {
        const x = e.target.closest('.chip-x');
        if (x) {
            const t = tileAt(current);
            if (t) saveTags(t, tagsOf(t).filter((_, i) => i !== Number(x.dataset.i)));
            return;
        }
        if (e.target === tagBox) tagInput.focus();
    });
    tagInput.addEventListener('keydown', e => {
        e.stopPropagation(); // keep ← → H S T Space for typing
        if (e.key === 'Enter') { e.preventDefault(); addTags(tagInput.value); }
        else if (e.key === 'Escape') tagInput.blur();
    });
    // A comma also finishes a tag (mobile keyboards send no usable keydown for it).
    tagInput.addEventListener('input', () => {
        if (tagInput.value.includes(',')) addTags(tagInput.value);
    });
    addEventListener('resize', () => { if (tagsOpen) fitStage(); });
    setTagsOpen(tagsOpen, false);

    // ----- Zoom: double tap / double click, drag to pan, pinch -----
    const ZOOM = 2.5, MAX_ZOOM = 4;
    let z = 1, tx = 0, ty = 0;

    // Unscaled size and resting centre of the photo (undoing the current transform).
    function base() {
        const r = lbImg.getBoundingClientRect();
        return { w: r.width / z, h: r.height / z, cx: r.left + r.width / 2 - tx, cy: r.top + r.height / 2 - ty };
    }

    // Keep the enlarged photo covering the screen: no empty gap at an edge.
    function clampPan() {
        const b = base();
        const fit = (t, size, c, view) => {
            const half = size * z / 2;
            return size * z <= view ? 0 : Math.min(half - c, Math.max(view - c - half, t));
        };
        tx = fit(tx, b.w, b.cx, innerWidth);
        ty = fit(ty, b.h, b.cy, innerHeight);
    }

    function applyZoom(animate) {
        lbImg.classList.toggle('no-anim', !animate);
        lbImg.style.transform = z > 1 ? 'translate(' + tx + 'px,' + ty + 'px) scale(' + z + ')' : '';
        lb.classList.toggle('is-zoomed', z > 1);
    }

    // Zoom to `nz`, keeping the photo point under (x, y) where it is on screen.
    function zoomAt(x, y, nz) {
        const b = base();
        const px = (x - b.cx - tx) / z, py = (y - b.cy - ty) / z;
        z = nz;
        tx = x - b.cx - px * z;
        ty = y - b.cy - py * z;
        clampPan();
    }

    function resetZoom(animate) { z = 1; tx = 0; ty = 0; applyZoom(animate); }

    function toggleZoom(x, y) {
        togglePlay(false);
        if (z > 1) { resetZoom(true); return; }
        zoomAt(x, y, ZOOM);
        applyZoom(true);
    }

    // Desktop: double click to zoom, drag with the mouse to pan.
    lbImg.addEventListener('dblclick', e => toggleZoom(e.clientX, e.clientY));
    lbImg.addEventListener('mousedown', e => {
        if (z === 1) return;
        e.preventDefault();
        const mx = e.clientX, my = e.clientY, ox = tx, oy = ty;
        const move = ev => { tx = ox + ev.clientX - mx; ty = oy + ev.clientY - my; clampPan(); applyZoom(false); };
        const up = () => { removeEventListener('mousemove', move); removeEventListener('mouseup', up); };
        addEventListener('mousemove', move);
        addEventListener('mouseup', up);
    });

    // Touch: double tap zooms, one finger pans while zoomed, two fingers pinch.
    // Not zoomed: swipe left/right changes photo, swipe down closes.
    let sx = 0, sy = 0, ox = 0, oy = 0, moved = false, pinch = null;
    let lastTap = 0, lastX = 0, lastY = 0;
    const dist = (a, b) => Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);

    function startDrag(touch) { sx = touch.clientX; sy = touch.clientY; ox = tx; oy = ty; }

    lbStage.addEventListener('touchstart', e => {
        if (e.touches.length === 2) {
            togglePlay(false);
            pinch = { d: dist(e.touches[0], e.touches[1]), z: z };
            moved = true;
            return;
        }
        startDrag(e.touches[0]);
        moved = false;
    }, { passive: true });

    lbStage.addEventListener('touchmove', e => {
        if (pinch && e.touches.length === 2) {
            e.preventDefault();
            const [a, b] = e.touches;
            const nz = Math.min(MAX_ZOOM, Math.max(1, pinch.z * dist(a, b) / pinch.d));
            zoomAt((a.clientX + b.clientX) / 2, (a.clientY + b.clientY) / 2, nz);
            applyZoom(false);
            return;
        }
        const t = e.touches[0];
        if (Math.abs(t.clientX - sx) > 8 || Math.abs(t.clientY - sy) > 8) moved = true;
        if (z > 1) {
            e.preventDefault();
            tx = ox + t.clientX - sx;
            ty = oy + t.clientY - sy;
            clampPan();
            applyZoom(false);
        }
    }, { passive: false });

    lbStage.addEventListener('touchend', e => {
        if (pinch) {
            if (e.touches.length < 2) {
                pinch = null;
                if (z < 1.1) resetZoom(true);
                // One finger still down: carry on panning from here without a jump.
                if (e.touches.length === 1) startDrag(e.touches[0]);
            }
            return;
        }
        if (e.touches.length) return;

        const t = e.changedTouches[0];
        if (!moved) {
            const now = Date.now();
            if (now - lastTap < 300 && Math.hypot(t.clientX - lastX, t.clientY - lastY) < 40) {
                e.preventDefault(); // no synthetic click / dblclick
                lastTap = 0;
                toggleZoom(t.clientX, t.clientY);
            } else {
                lastTap = now; lastX = t.clientX; lastY = t.clientY;
            }
            return;
        }
        if (z > 1) return; // that was a pan

        const dx = t.clientX - sx, dy = t.clientY - sy;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) { togglePlay(false); dx < 0 ? next() : prev(); }
        else if (dy > 90 && Math.abs(dy) > Math.abs(dx)) close();
    });
})();
</script>
</body>
</html>
