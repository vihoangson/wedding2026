<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class WeddingPhotoController extends Controller
{
    private const FOLDER = 'small';

    private const PER_PAGE = 20;

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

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
        $offset = ($page - 1) * self::PER_PAGE;

        $photos = new LengthAwarePaginator(
            array_slice($all, $offset, self::PER_PAGE),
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
     * "hidden" in the JSON are left out everywhere.
     */
    private function tabs(array $photos): array
    {
        $file = resource_path('data/photo-categories.json');
        $data = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
        $categories = $data['categories'] ?? [];
        $hidden = array_flip($data['hidden'] ?? []);

        $path = fn (array $photo) => self::FOLDER.'/'.$photo['name'].'.'.$photo['ext'];
        $photos = array_values(array_filter($photos, fn (array $photo) => ! isset($hidden[$path($photo)])));

        $byPath = [];
        foreach ($photos as $photo) {
            $byPath[$path($photo)] = $photo;
        }

        $tabs = ['' => ['name' => 'Tất cả', 'photos' => $photos]];
        $used = [];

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
