<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncLegacySession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // PHP is the source of truth for the legacy pages. Remove its previous
        // snapshot from Laravel first so a login/logout cannot leave stale
        // account data behind, while preserving Laravel's own session values.
        $previousLegacyKeys = $request->session()->pull('_legacy_session_keys', []);
        if (is_array($previousLegacyKeys)) {
            foreach ($previousLegacyKeys as $key) {
                if (is_string($key)) {
                    $request->session()->forget($key);
                }
            }
        }

        $legacySession = $_SESSION ?? [];
        $legacyKeysBeforeRequest = array_keys($legacySession);
        foreach ($legacySession as $key => $value) {
            $request->session()->put($key, $value);
        }
        $request->session()->put('_legacy_session_keys', array_keys($legacySession));

        try {
            $response = $next($request);

            // Legacy pages can create or consume one-time values (for example,
            // the booking form token) while Laravel's request is in progress.
            // Copy those changes into Laravel instead of overwriting PHP's session.
            $legacySession = $_SESSION ?? [];
            $laravelSession = $request->session()->all();

            // Respect Laravel middleware that deliberately removes a legacy
            // identity key (for example, when a staff account is no longer active).
            foreach ($legacyKeysBeforeRequest as $key) {
                if (array_key_exists($key, $legacySession) && !array_key_exists($key, $laravelSession)) {
                    unset($_SESSION[$key]);
                    unset($legacySession[$key]);
                }
            }

            foreach (array_diff($legacyKeysBeforeRequest, array_keys($legacySession)) as $key) {
                if (is_string($key)) {
                    $request->session()->forget($key);
                }
            }
            foreach ($legacySession as $key => $value) {
                $request->session()->put($key, $value);
            }
            $request->session()->put('_legacy_session_keys', array_keys($legacySession));

            return $response;
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
        }
    }
}
