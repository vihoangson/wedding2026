<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class WeddingPhotoController extends Controller
{
    private const FOLDER = 'small';

    private const PER_PAGE = 20;

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** Photos hidden from the album page itself (admin PIN), kept out of git. */
    private const HIDDEN_FILE = 'anh-cuoi-hidden.json';

    /** Highlighted ("star") photos, marked from the album page (admin PIN), kept out of git. */
    private const HIGHLIGHT_FILE = 'anh-cuoi-highlight.json';

    /** Slug of the filter tab listing the highlighted photos. */
    private const HIGHLIGHT_TAB = 'noi-bat';

    /** Photo tags, edited from the album page (admin PIN), kept out of git: {path: [tag, ...]}. */
    private const TAGS_FILE = 'anh-cuoi-tags.json';

    private const MAX_TAGS = 20;

    private const MAX_TAG_LENGTH = 40;

    /** Session key: unix time until which hide / star / tags need no admin PIN. */
    private const ADMIN_SESSION = 'album_admin_until';

    /**
     * GET /anh-cuoi — wedding photo album from the S3 "small" folder,
     * 20 photos a page. ?format=json returns one page for infinite scroll.
     */
    public function index(Request $request)
    {
        $photos = $this->photos();
        $tabs = $this->tabs($photos);
        $cat = (string) $request->query('cat', '');
        if (! isset($tabs[$cat])) {
            $cat = '';
        }
        $all = $tabs[$cat]['photos'];

        // ?tag= narrows the open tab to photos carrying that tag (case-insensitive).
        // Tag counts are for the open tab, so the tag row matches what's on screen.
        $tagMap = $this->tagMap();
        $tagCounts = [];
        foreach ($all as $photo) {
            foreach ($tagMap[$this->path($photo)] ?? [] as $t) {
                $tagCounts[$t] = ($tagCounts[$t] ?? 0) + 1;
            }
        }
        arsort($tagCounts);
        $tag = $this->normalizeTag((string) $request->query('tag', ''));
        if ($tag !== '') {
            $key = mb_strtolower($tag);
            foreach (array_keys($tagCounts) as $t) {
                if (mb_strtolower($t) === $key) {
                    $tag = $t;
                }
            }
            $all = array_values(array_filter($all, fn (array $photo) => in_array(
                $key, array_map('mb_strtolower', $tagMap[$this->path($photo)] ?? []), true
            )));
        }

        $page = max(1, (int) $request->query('page', 1));
        $lastPage = max(1, (int) ceil(count($all) / self::PER_PAGE));
        $page = min($page, $lastPage);
        // "shift" = photos hidden on the open page since it loaded, so the next
        // page starts where the visitor actually is instead of skipping photos.
        $offset = max(0, ($page - 1) * self::PER_PAGE - max(0, (int) $request->query('shift', 0)));

        $starred = array_flip($this->listFile(self::HIGHLIGHT_FILE, 'highlight'));
        $items = array_map(fn (array $photo) => $photo + [
            'star' => isset($starred[$this->path($photo)]),
            'tags' => $tagMap[$this->path($photo)] ?? [],
        ], array_slice($all, $offset, self::PER_PAGE));

        $photos = new LengthAwarePaginator(
            $items,
            count($all),
            self::PER_PAGE,
            $page,
            ['path' => $request->url()]
        );
        if ($cat !== '') {
            $photos->appends('cat', $cat);
        }
        if ($tag !== '') {
            $photos->appends('tag', $tag);
        }

        if ($request->query('format') === 'json') {
            return response()->json([
                'page' => $page,
                'last_page' => $lastPage,
                'offset' => $offset,
                'photos' => $photos->items(),
                'next_page_url' => $photos->nextPageUrl(),
            ]);
        }

        return view('anh-cuoi.index', [
            'photos' => $photos,
            'offset' => $offset,
            'total' => count($all),
            'cat' => $cat,
            'tag' => $tag,
            'tagCounts' => $tagCounts,
            'allTags' => $this->allTags($tagMap),
            'adminSeconds' => $this->adminSecondsLeft($request),
            'tabs' => array_map(fn (array $tab) => [
                'name' => $tab['name'],
                'count' => count($tab['photos']),
            ], $tabs),
        ]);
    }

    /**
     * Filter tabs keyed by slug ('' = all): "Tất cả", one per category in
     * resources/data/photo-categories.json (in the file's order), then
     * "Ảnh khác" for photos that belong to no category. Paths listed under
     * "hidden" in the JSON, or hidden from the page (storage/app/anh-cuoi-hidden.json),
     * are left out everywhere.
     */
    private function tabs(array $photos): array
    {
        $file = resource_path('data/photo-categories.json');
        $data = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
        $categories = $data['categories'] ?? [];
        $hidden = array_flip(array_merge($data['hidden'] ?? [], $this->listFile(self::HIDDEN_FILE, 'hidden')));

        $path = fn (array $photo) => self::FOLDER.'/'.$photo['name'].'.'.$photo['ext'];
        $photos = array_values(array_filter($photos, fn (array $photo) => ! isset($hidden[$path($photo)])));

        $byPath = [];
        foreach ($photos as $photo) {
            $byPath[$path($photo)] = $photo;
        }

        $tabs = ['' => ['name' => 'Tất cả', 'photos' => $photos]];
        $used = [];

        // "Nổi bật": highlighted photos, in album order.
        $starred = array_flip($this->listFile(self::HIGHLIGHT_FILE, 'highlight'));
        $stars = array_values(array_filter($photos, fn (array $photo) => isset($starred[$path($photo)])));
        if ($stars) {
            $tabs[self::HIGHLIGHT_TAB] = ['name' => '★ Nổi bật', 'photos' => $stars];
        }

        foreach ($categories as $category) {
            $list = [];
            foreach ($category['photos'] ?? [] as $path) {
                if (isset($byPath[$path])) {
                    $list[] = $byPath[$path];
                    $used[$path] = true;
                }
            }
            if ($list) {
                $tabs[$category['slug']] = ['name' => $category['name'], 'photos' => $list];
            }
        }

        $others = array_values(array_filter(
            $photos,
            fn (array $photo) => ! isset($used[self::FOLDER.'/'.$photo['name'].'.'.$photo['ext']])
        ));
        if ($used && $others) {
            $tabs['khac'] = ['name' => 'Ảnh khác', 'photos' => $others];
        }

        return $tabs;
    }

    /**
     * POST /anh-cuoi/hide — hide one photo from the album (admin PIN required).
     * With "check": true only the PIN is verified, so the page can show its
     * confirm step; the real call then adds the photo to the hidden list.
     */
    public function hide(Request $request)
    {
        return $this->adminListAction($request, self::HIDDEN_FILE, 'hidden', true,
            'Ảnh bị ẩn từ trang /anh-cuoi (nút ẩn + PIN quản trị). Xoá dòng để hiện lại.');
    }

    /**
     * POST /anh-cuoi/highlight — add a photo to the highlight ("Nổi bật") list,
     * or take it out with "on": false. Same admin PIN + "check" flow as hide().
     */
    public function highlight(Request $request)
    {
        return $this->adminListAction($request, self::HIGHLIGHT_FILE, 'highlight', $request->boolean('on', true),
            'Ảnh nổi bật đánh dấu từ trang /anh-cuoi (nút sao + PIN quản trị). Lọc bằng tab «Nổi bật» (?cat=noi-bat).');
    }

    /** Admin PIN check, then add/remove one photo path in a storage/app JSON list. */
    private function adminListAction(Request $request, string $file, string $key, bool $add, string $note)
    {
        if ($denied = $this->adminGate($request)) {
            return $denied;
        }
        $seconds = $this->adminSecondsLeft($request);

        if ($request->boolean('check')) {
            return response()->json(['ok' => true, 'seconds' => $seconds]);
        }

        $path = (string) $request->input('path', '');
        if (! $this->isKnownPath($path)) {
            return response()->json(['ok' => false, 'error' => 'path'], 404);
        }

        // Read-modify-write under an exclusive file lock (two admins at once).
        $this->updateJson($file, function (array $data) use ($key, $path, $add, $note) {
            $list = $data[$key] ?? [];
            if ($add === in_array($path, $list, true)) {
                return null; // nothing to change
            }
            $list = $add ? [...$list, $path] : array_values(array_diff($list, [$path]));

            return ['note' => $note, $key => array_values($list)];
        });

        return response()->json(['ok' => true, 'on' => $add, 'seconds' => $seconds]);
    }

    /**
     * POST /anh-cuoi/tags — replace one photo's tags: {path, tags: [..]} (admin PIN,
     * same "check" flow as hide()). Tags are trimmed, deduplicated case-insensitively,
     * at most 20 a photo and 40 characters each. Returns the saved tags and the
     * album-wide tag list (for autocomplete).
     */
    public function tags(Request $request)
    {
        if ($denied = $this->adminGate($request)) {
            return $denied;
        }
        $seconds = $this->adminSecondsLeft($request);

        if ($request->boolean('check')) {
            return response()->json(['ok' => true, 'seconds' => $seconds]);
        }

        $path = (string) $request->input('path', '');
        if (! $this->isKnownPath($path)) {
            return response()->json(['ok' => false, 'error' => 'path'], 404);
        }

        $tags = [];
        foreach ((array) $request->input('tags', []) as $t) {
            $t = $this->normalizeTag((string) $t);
            if ($t !== '' && ! isset($tags[mb_strtolower($t)])) {
                $tags[mb_strtolower($t)] = $t;
            }
        }
        $tags = array_slice(array_values($tags), 0, self::MAX_TAGS);

        $map = $this->updateJson(self::TAGS_FILE, function (array $data) use ($path, $tags) {
            $map = $data['tags'] ?? [];
            if ($tags) {
                $map[$path] = $tags;
            } else {
                unset($map[$path]);
            }
            ksort($map, SORT_NATURAL);

            return [
                'note' => 'Tag của ảnh, sửa từ trang /anh-cuoi (nút Tags + PIN quản trị). Lọc bằng ?tag=…',
                'tags' => $map,
            ];
        })['tags'];

        return response()->json(['ok' => true, 'tags' => $tags, 'all' => $this->allTags($map), 'seconds' => $seconds]);
    }

    /**
     * Admin PIN check shared by hide / star / tags. A correct PIN opens an admin
     * window in the session (see adminSecondsLeft) in which no PIN is needed;
     * every admin action renews it. Returns an error response, or null when allowed.
     */
    private function adminGate(Request $request)
    {
        if ($this->adminSecondsLeft($request) === 0) {
            // Wrong admin PINs: at most 5 a minute per IP (a 4-digit PIN can't be brute-forced).
            $limitKey = 'album-admin-pin|'.$request->ip();
            if (RateLimiter::tooManyAttempts($limitKey, 5)) {
                return response()->json(['ok' => false, 'error' => 'throttled'], 429);
            }
            $pin = preg_replace('/\D/', '', (string) $request->input('pin', ''));
            if ($pin === '' || ! hash_equals((string) config('wedding.album_admin_pin'), $pin)) {
                RateLimiter::hit($limitKey, 60);

                return response()->json(['ok' => false, 'error' => 'pin'], 422);
            }
        }
        // Open or renew the window: it lasts N minutes after the last admin action.
        $request->session()->put(self::ADMIN_SESSION, time() + 60 * max(1, (int) config('wedding.album_admin_minutes', 5)));

        return null;
    }

    private function path(array $photo): string
    {
        return self::FOLDER.'/'.$photo['name'].'.'.$photo['ext'];
    }

    private function isKnownPath(string $path): bool
    {
        return in_array($path, array_map(fn (array $photo) => $this->path($photo), $this->photos()), true);
    }

    /** One tag cleaned up: single spaces, no control characters, at most 40 characters. */
    private function normalizeTag(string $tag): string
    {
        $tag = trim(preg_replace('/[\s\p{C}]+/u', ' ', $tag) ?? '');

        return mb_substr(trim($tag, " ,#"), 0, self::MAX_TAG_LENGTH);
    }

    /** {path: [tag, ...]} from storage/app/anh-cuoi-tags.json. */
    private function tagMap(): array
    {
        $file = storage_path('app/'.self::TAGS_FILE);

        return is_file($file) ? (json_decode((string) file_get_contents($file), true)['tags'] ?? []) : [];
    }

    /** Every tag used in the album, most used first. */
    private function allTags(array $map): array
    {
        $counts = [];
        foreach ($map as $tags) {
            foreach ($tags as $t) {
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
        }
        arsort($counts);

        return array_keys($counts);
    }

    /**
     * Read-modify-write a storage/app JSON file under an exclusive lock.
     * $change gets the current data and returns the new data, or null to leave it.
     * Returns the data as it now stands.
     */
    private function updateJson(string $file, callable $change): array
    {
        $fh = fopen(storage_path('app/'.$file), 'c+');
        flock($fh, LOCK_EX);
        $data = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
        $new = $change($data);
        if ($new !== null) {
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($fh);
            $data = $new;
        }
        flock($fh, LOCK_UN);
        fclose($fh);

        return $data;
    }

    /** Seconds left in this visitor's admin window (0 = PIN needed). */
    private function adminSecondsLeft(Request $request): int
    {
        return max(0, (int) $request->session()->get(self::ADMIN_SESSION, 0) - time());
    }

    /** One path list ($key) from a JSON file in storage/app; [] if missing. */
    private function listFile(string $file, string $key): array
    {
        $file = storage_path('app/'.$file);

        return is_file($file) ? (json_decode((string) file_get_contents($file), true)[$key] ?? []) : [];
    }

    /**
     * Every photo URL in the folder, naturally sorted. Listing 1600+ objects
     * on S3 takes a few seconds, so the list is cached for 30 minutes.
     */
    private function photos(): array
    {
        return Cache::remember('anh-cuoi:photos:v2', now()->addMinutes(30), function () {
            $disk = Storage::disk('s3');

            $files = array_values(array_filter(
                $disk->files(self::FOLDER),
                fn (string $path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true)
            ));
            natsort($files);

            return array_map(fn (string $path) => [
                'url' => $disk->url($path),
                'name' => pathinfo($path, PATHINFO_FILENAME),
                'ext' => pathinfo($path, PATHINFO_EXTENSION),
            ], array_values($files));
        });
    }
}
