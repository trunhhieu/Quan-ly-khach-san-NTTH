<?php

/**
 * Local PHP built-in server router mirroring the root .htaccess rules.
 *
 * Usage (from repository root):
 *   php -S 127.0.0.1:8000 -t . backend/dev-router.php
 */

$root = dirname(__DIR__);
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// Block direct access to backend source tree
if (preg_match('#^/backend(?:/|$)#i', $uri)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Keep admin static HTML behind Laravel authentication
if (preg_match('#^/frontend/admin/pages(?:/|$)#i', $uri)) {
    header('Location: /admin/dashboard.html', true, 302);
    return true;
}

// Dispatch legacy PHP endpoints identically to .htaccess
$legacyScript = null;
if (preg_match('#^/(booking|change-password|home|my-bookings|policies|profile|room-detail|rooms|services|support)\.php$#i', $uri, $m)) {
    $legacyScript = $root . '/backend/legacy/customer/' . $m[1] . '.php';
} elseif (preg_match('#^/routes/(booking-review|change-password|legacy-api|profile)\.php$#i', $uri, $m)) {
    $legacyScript = $root . '/backend/legacy/routes/' . $m[1] . '.php';
} elseif (preg_match('#^/staff/(api|auth|index|logout)\.php$#i', $uri, $m)) {
    $legacyScript = $root . '/backend/legacy/staff/' . $m[1] . '.php';
}
if ($legacyScript !== null && is_file($legacyScript)) {
    chdir(dirname($legacyScript));
    require $legacyScript;
    return true;
}

// Resolve static assets identically to .htaccess
$mapped = null;
if (preg_match('#^/staff/assets/(.+)$#', $uri, $m)) {
    $mapped = $root . '/frontend/assets/staff/' . $m[1];
} elseif (preg_match('#^/assets/(.+)$#', $uri, $m)) {
    $mapped = $root . '/frontend/assets/' . $m[1];
} elseif (preg_match('#^/client/(css|js|images)/(.+)$#', $uri, $m)) {
    $mapped = $root . '/frontend/assets/' . $m[1] . '/' . $m[2];
} elseif (preg_match('#^/staff/(css|js)/(.+)$#', $uri, $m)) {
    $mapped = $root . '/frontend/assets/staff/' . $m[2];
} elseif (str_starts_with($uri, '/frontend/')) {
    $mapped = $root . $uri;
} else {
    $candidate = $root . $uri;
    if ($uri !== '/' && is_file($candidate)) {
        $mapped = $candidate;
    }
}

if ($mapped !== null && is_file($mapped)) {
    $realRoot = realpath($root);
    $realFile = realpath($mapped);
    if ($realRoot && $realFile && str_starts_with($realFile, $realRoot)) {
        $ext = strtolower(pathinfo($realFile, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css' => 'text/css; charset=UTF-8',
            'js', 'mjs' => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'html', 'htm' => 'text/html; charset=UTF-8',
            default => mime_content_type($realFile) ?: 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'svg', 'woff2', 'woff', 'ttf'], true)) {
            header('Cache-Control: public, max-age=3600');
        } elseif (in_array($ext, ['css', 'js', 'mjs'], true)) {
            header('Cache-Control: no-cache');
        }
        header('Content-Length: ' . filesize($realFile));
        readfile($realFile);
        return true;
    }
}

// Dispatch all remaining routes through Laravel
chdir($root);
require $root . '/index.php';
return true;
