<?php

namespace App\Http\Controllers;

use App\Actions\ShortLink\BuildDestinationUrl;
use App\Actions\ShortLink\RecordShortLinkClick;
use App\Actions\ShortLink\ResolveShortLink;
use App\Support\ShortLink\VisitorContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShortLinkRedirectController extends Controller
{
    public function __invoke(
        Request $request,
        string $slug,
        ResolveShortLink $resolve,
        RecordShortLinkClick $record,
        BuildDestinationUrl $destination,
    ): RedirectResponse {
        $link = $resolve->execute($slug);

        abort_if($link === null, 404);

        // HEAD comes from link checkers and monitors, not people opening the link.
        if (! $request->isMethod('HEAD')) {
            try {
                $record->execute($link, VisitorContext::fromRequest($request));
            } catch (\Throwable $e) {
                // Analytics must never block the redirect.
                Log::warning('Failed to record short link click', ['slug' => $link->slug, 'error' => $e->getMessage()]);
            }
        }

        return redirect()
            ->away($destination->execute($link->destination_url, $request->server('QUERY_STRING')), 302)
            ->header('Cache-Control', 'no-store, max-age=0');
    }
}
