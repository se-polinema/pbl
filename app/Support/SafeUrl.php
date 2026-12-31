<?php

namespace App\Support;

/** HARD-16: the only links from outside that are stored are https ones. */
class SafeUrl
{
    public static function isHttps(?string $url): bool
    {
        return $url !== null
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && (string) parse_url($url, PHP_URL_HOST) !== '';
    }
}
