<?php

namespace App\Support\ShortLink;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What we keep about one visit to a short link. Parsed from the request
 * headers; the visitor's IP is only ever used to build a one-way hash.
 */
final readonly class VisitorContext
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegrambot|discordbot|slackbot|twitterbot|linkedinbot|embedly|headlesschrome|curl|wget|python-requests|go-http-client|okhttp|preview|httpclient|axios|node-fetch/i';

    public function __construct(
        public bool $isBot,
        public string $deviceType,
        public ?string $browser,
        public ?string $os,
        public ?string $country,
        public ?string $referrerHost,
        public ?string $referrerUrl,
        public ?string $queryString,
        public string $visitorHash,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $ua = trim((string) $request->userAgent());
        $isBot = $ua === '' || preg_match(self::BOT_PATTERN, $ua) === 1;
        $ip = $request->header('CF-Connecting-IP') ?: $request->ip();
        $referrer = $request->headers->get('referer');

        return new self(
            isBot: $isBot,
            deviceType: $isBot ? 'bot' : self::deviceType($ua),
            browser: $isBot ? null : self::browser($ua),
            os: $isBot ? null : self::os($ua),
            country: self::country($request->header('CF-IPCountry')),
            referrerHost: self::referrerHost($referrer),
            referrerUrl: $referrer ? Str::limit($referrer, 2048, '') : null,
            queryString: $request->server('QUERY_STRING') ?: null,
            visitorHash: substr(hash('sha256', $ip.'|'.$ua.'|'.config('app.key')), 0, 32),
        );
    }

    private static function deviceType(string $ua): string
    {
        return match (true) {
            preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua) === 1 => 'tablet',
            preg_match('/Mobile|iPhone|iPod|Android.*Mobile/i', $ua) === 1 => 'mobile',
            preg_match('/Windows|Macintosh|X11|Linux|CrOS/i', $ua) === 1 => 'desktop',
            default => 'unknown',
        };
    }

    private static function browser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'EdgA/') || str_contains($ua, 'EdgiOS/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser/') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Other',
        };
    }

    private static function os(string $ua): string
    {
        return match (true) {
            preg_match('/iPhone|iPad|iPod/', $ua) === 1 => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') || str_contains($ua, 'X11') => 'Linux',
            default => 'Other',
        };
    }

    private static function country(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return preg_match('/^[A-Z]{2}$/', $code) === 1 && $code !== 'XX' && $code !== 'T1' ? $code : null;
    }

    private static function referrerHost(?string $referrer): ?string
    {
        $host = $referrer ? parse_url($referrer, PHP_URL_HOST) : null;

        if (! is_string($host) || $host === '') {
            return null;
        }

        return Str::of($host)->lower()->replaceMatches('/^www\./', '')->toString();
    }
}
