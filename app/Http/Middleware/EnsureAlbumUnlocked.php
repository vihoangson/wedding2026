<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AlbumPinController;
use Closure;
use Illuminate\Http\Request;

/**
 * Guards /anh-cuoi behind the album PIN. Without a valid unlock cookie the
 * PIN keypad is shown in place of the album (same URL, so unlocking just
 * reloads the page). A valid cookie is renewed on every visit, so a guest
 * who keeps coming back never has to type the PIN again.
 */
class EnsureAlbumUnlocked
{
    public function handle(Request $request, Closure $next)
    {
        if (! AlbumPinController::isUnlocked($request)) {
            if ($request->expectsJson() || $request->query('format') === 'json') {
                return response()->json(['error' => 'locked'], 401);
            }

            return response()
                ->view('anh-cuoi.pin', [], 200)
                ->header('Cache-Control', 'no-store')
                ->header('X-Robots-Tag', 'noindex');
        }

        $response = $next($request);

        // Sliding expiry: push the cookie's lifetime forward again.
        return $response->withCookie(AlbumPinController::unlockCookie($request));
    }
}
