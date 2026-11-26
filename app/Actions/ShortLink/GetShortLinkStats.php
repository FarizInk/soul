<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GetShortLinkStats
{
    public const RANGES = ['7d' => 7, '30d' => 30, '90d' => 90, 'all' => null];

    private const TOP = 10;

    /**
     * Click analytics for one link. Days are local days in config('shortlinks.timezone').
     *
     * @return array{
     *     range: string, timezone: string,
     *     totals: array{clicks: int, unique_visitors: int, bot_clicks: int},
     *     daily: list<array{date: string, clicks: int}>,
     *     referrers: list<array{label: string, count: int}>,
     *     countries: list<array{label: string, count: int}>,
     *     devices: list<array{label: string, count: int}>,
     *     browsers: list<array{label: string, count: int}>,
     *     os: list<array{label: string, count: int}>,
     * }
     */
    public function execute(ShortLink $link, string $range = '30d', bool $includeBots = false): array
    {
        $range = array_key_exists($range, self::RANGES) ? $range : '30d';
        $tz = (string) config('shortlinks.timezone', 'UTC');

        $today = CarbonImmutable::now($tz)->startOfDay();
        $days = self::RANGES[$range];
        $start = $days !== null
            ? $today->subDays($days - 1)
            : CarbonImmutable::parse($link->created_at)->setTimezone($tz)->startOfDay()->min($today);

        $clicks = ShortLinkClick::query()
            ->where('short_link_id', $link->getKey())
            ->where('clicked_at', '>=', $start->utc())
            ->get(['clicked_at', 'referrer_host', 'country', 'device_type', 'browser', 'os', 'is_bot', 'visitor_hash']);

        $bots = $clicks->where('is_bot', true);
        $counted = $includeBots ? $clicks : $clicks->where('is_bot', false);

        $perDay = $counted->countBy(fn (ShortLinkClick $c) => $c->clicked_at->setTimezone($tz)->format('Y-m-d'));
        $daily = [];
        for ($day = $start; $day->lte($today); $day = $day->addDay()) {
            $key = $day->format('Y-m-d');
            $daily[] = ['date' => $key, 'clicks' => (int) ($perDay[$key] ?? 0)];
        }

        return [
            'range' => $range,
            'timezone' => $tz,
            'totals' => [
                'clicks' => $counted->count(),
                'unique_visitors' => $counted->pluck('visitor_hash')->unique()->count(),
                'bot_clicks' => $bots->count(),
            ],
            'daily' => $daily,
            'referrers' => $this->rank($counted, 'referrer_host', 'Direct'),
            'countries' => $this->rank($counted, 'country'),
            'devices' => $this->rank($counted, 'device_type'),
            'browsers' => $this->rank($counted, 'browser'),
            'os' => $this->rank($counted, 'os'),
        ];
    }

    /**
     * @param  Collection<int, ShortLinkClick>  $clicks
     * @return list<array{label: string, count: int}>
     */
    private function rank(Collection $clicks, string $field, string $fallback = 'Unknown'): array
    {
        return $clicks
            ->countBy(fn (ShortLinkClick $c) => $c->{$field} ?: $fallback)
            ->map(fn (int $count, string $label) => ['label' => $label, 'count' => $count])
            ->sortBy([['count', 'desc'], ['label', 'asc']])
            ->take(self::TOP)
            ->values()
            ->all();
    }
}
