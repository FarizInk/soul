<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;
use App\Support\ShortLink\VisitorContext;
use Illuminate\Support\Facades\DB;

class RecordShortLinkClick
{
    public function execute(ShortLink $link, VisitorContext $ctx): void
    {
        DB::transaction(function () use ($link, $ctx) {
            $now = now();

            $link->clicks()->create([
                'clicked_at' => $now,
                'referrer_host' => $ctx->referrerHost,
                'referrer_url' => $ctx->referrerUrl,
                'country' => $ctx->country,
                'device_type' => $ctx->deviceType,
                'browser' => $ctx->browser,
                'os' => $ctx->os,
                'is_bot' => $ctx->isBot,
                'visitor_hash' => $ctx->visitorHash,
                'query_string' => $ctx->queryString,
            ]);

            if (! $ctx->isBot) {
                ShortLink::whereKey($link->getKey())->update([
                    'clicks_count' => DB::raw('clicks_count + 1'),
                    'last_clicked_at' => $now,
                ]);
            }
        });
    }
}
