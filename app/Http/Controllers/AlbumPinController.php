<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class AlbumPinController extends Controller
{
    public const COOKIE = 'album_unlocked';

    /** Browsers cap cookie lifetime at about 400 days, so ask for exactly that. */
    private const LIFETIME_MINUTES = 400 * 24 * 60;

    /**
     * POST /anh-cuoi/unlock — check the PIN typed on the keypad.
     * Answers JSON for the keypad's fetch(), or redirects for a plain form post.
     */
    public function unlock(Request $request)
    {
        $pin = preg_replace('/\D/', '', (string) $request->input('pin', ''));
        $ok = $pin !== '' && hash_equals((string) config('wedding.album_pin'), $pin);
        $to = $this->safeRedirect((string) $request->input('to', ''));

        if ($request->expectsJson()) {
            $response = response()->json(['ok' => $ok, 'redirect' => $to], $ok ? 200 : 422);
        } else {
            $response = $ok ? redirect($to) : redirect($to)->with('album_pin_error', true);
        }

        return $ok ? $response->withCookie(self::unlockCookie($request)) : $response;
    }

    public static function isUnlocked(Request $request): bool
    {
        $value = (string) $request->cookie(self::COOKIE, '');

        return $value !== '' && hash_equals(self::token(), $value);
    }

    /**
     * The cookie value is tied to the current PIN and APP_KEY (and the cookie
     * is also encrypted by Laravel), so it can't be forged, and changing the
     * PIN logs everyone out.
     */
    public static function unlockCookie(Request $request): Cookie
    {
        return cookie(self::COOKIE, self::token(), self::LIFETIME_MINUTES, '/', null, $request->isSecure(), true, false, 'lax');
    }

    private static function token(): string
    {
        return hash_hmac('sha256', 'album-pin:'.config('wedding.album_pin'), (string) config('app.key'));
    }

    /** Only allow going back to the album itself (no open redirect). */
    private function safeRedirect(string $to): string
    {
        $path = parse_url($to, PHP_URL_PATH) ?: '';
        if (! str_starts_with($path, '/anh-cuoi') || str_starts_with($path, '/anh-cuoi/unlock')) {
            return route('anh-cuoi');
        }
        $query = parse_url($to, PHP_URL_QUERY);

        return url($path).($query ? '?'.$query : '');
    }
}
