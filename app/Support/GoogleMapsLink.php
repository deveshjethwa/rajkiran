<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Turns whatever Google Maps link the shop owner pastes (a share link such as
 * maps.app.goo.gl/..., a full place URL, or an embed URL) into exact
 * coordinates, an embeddable map URL and a directions URL.
 */
class GoogleMapsLink
{
    /**
     * @return array{link: string, lat: float, lng: float, name: ?string, embed: string, directions: string}|null
     */
    public static function resolve(string $url): ?array
    {
        $url = trim($url);
        $expanded = self::isShortLink($url) ? self::expand($url) : $url;

        if ($expanded === null) {
            return null;
        }

        $coordinates = self::coordinates($expanded);

        if ($coordinates === null) {
            return null;
        }

        [$lat, $lng] = $coordinates;

        return [
            'link' => $url,
            'lat' => $lat,
            'lng' => $lng,
            'name' => self::placeName($expanded),
            'embed' => self::embedUrl($lat, $lng),
            'directions' => self::directionsUrl($lat, $lng),
        ];
    }

    public static function isGoogleMapsUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (self::isShortLink($url) || str_starts_with($host, 'maps.google.')) {
            return true;
        }

        return preg_match('/(^|\.)google\.[a-z.]+$/', $host) === 1
            && str_starts_with((string) parse_url($url, PHP_URL_PATH), '/maps');
    }

    public static function embedUrl(float $lat, float $lng): string
    {
        return sprintf('https://maps.google.com/maps?q=%s,%s&z=17&hl=en&output=embed', $lat, $lng);
    }

    public static function directionsUrl(float $lat, float $lng): string
    {
        return sprintf('https://www.google.com/maps/dir/?api=1&destination=%s,%s', $lat, $lng);
    }

    protected static function isShortLink(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 'maps.app.goo.gl' || ($host === 'goo.gl' && str_starts_with((string) parse_url($url, PHP_URL_PATH), '/maps'));
    }

    /**
     * Follow a short link's redirects (without loading the page) to the full Maps URL.
     */
    protected static function expand(string $url): ?string
    {
        try {
            for ($hop = 0; $hop < 5; $hop++) {
                $response = Http::withoutRedirecting()->timeout(10)->get($url);
                $location = $response->header('Location');

                if (! $response->redirect() || $location === '') {
                    return $url;
                }

                $url = $location;

                if (! self::isShortLink($url)) {
                    return $url;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Prefer the pin position (!3d…!4d…), then a query (q=lat,lng), then the camera centre (@lat,lng).
     *
     * @return array{0: float, 1: float}|null
     */
    protected static function coordinates(string $url): ?array
    {
        $url = urldecode($url);

        /* "Embed a map" URLs store longitude first: !2d<lng>!3d<lat>. */
        if (preg_match('/!2d(-?\d{1,3}\.\d+)!3d(-?\d{1,2}\.\d+)/', $url, $m)) {
            return [round((float) $m[2], 7), round((float) $m[1], 7)];
        }

        $patterns = [
            '/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/',
            '/[?&](?:q|query|ll|destination)=(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/',
            '/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];

                if (abs($lat) <= 90 && abs($lng) <= 180) {
                    return [round($lat, 7), round($lng, 7)];
                }
            }
        }

        return null;
    }

    protected static function placeName(string $url): ?string
    {
        if (preg_match('#/maps/place/([^/@]+)#', $url, $m)) {
            return trim(str_replace('+', ' ', urldecode($m[1]))) ?: null;
        }

        return null;
    }
}
