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

    /** Session key: unix time until which hide / star need no admin PIN. */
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

        $page = max(1, (int) $request->query('page', 1));
        $lastPage = max(1, (int) ceil(count($all) / self::PER_PAGE));
        $page = min($page, $lastPage);
        // "shift" = photos hidden on the open page since it loaded, so the next
        // page starts where the visitor actually is instead of skipping photos.
        $offset = max(0, ($page - 1) * self::PER_PAGE - max(0, (int) $request->query('shift', 0)));

        $starred = array_flip($this->listFile(self::HIGHLIGHT_FILE, 'highlight'));
        $items = array_map(fn (array $photo) => $photo + [
            'star' => isset($starred[self::FOLDER.'/'.$photo['name'].'.'.$photo['ext']]),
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
        // A correct PIN opens an admin window in the session (see adminSecondsLeft);
        // inside it no PIN is needed.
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
        $seconds = $this->adminSecondsLeft($request);

        if ($request->boolean('check')) {
            return response()->json(['ok' => true, 'seconds' => $seconds]);
        }

        $path = (string) $request->input('path', '');
        $known = array_map(fn (array $photo) => self::FOLDER.'/'.$photo['name'].'.'.$photo['ext'], $this->photos());
        if (! in_array($path, $known, true)) {
            return response()->json(['ok' => false, 'error' => 'path'], 404);
        }

        // Read-modify-write under an exclusive file lock (two admins at once).
        $fh = fopen(storage_path('app/'.$file), 'c+');
        flock($fh, LOCK_EX);
        $list = json_decode(stream_get_contents($fh) ?: '[]', true)[$key] ?? [];
        $has = in_array($path, $list, true);
        if ($add !== $has) {
            $list = $add ? [...$list, $path] : array_values(array_diff($list, [$path]));
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode([
                'note' => $note,
                $key => array_values($list),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($fh);
        }
        flock($fh, LOCK_UN);
        fclose($fh);

        return response()->json(['ok' => true, 'on' => $add, 'seconds' => $seconds]);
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
