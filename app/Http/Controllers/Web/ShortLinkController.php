<?php

namespace App\Http\Controllers\Web;

use App\Actions\ShortLink\CreateShortLink;
use App\Actions\ShortLink\DeleteShortLink;
use App\Actions\ShortLink\GetShortLinkStats;
use App\Actions\ShortLink\ToggleShortLink;
use App\Actions\ShortLink\UpdateShortLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShortLink\StoreShortLinkRequest;
use App\Http\Requests\ShortLink\UpdateShortLinkRequest;
use App\Models\ShortLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShortLinkController extends Controller
{
    public function index(Request $request, GetShortLinkStats $stats): Response
    {
        $search = $request->string('search')->trim()->toString();
        $range = array_key_exists($request->input('range'), GetShortLinkStats::RANGES) ? $request->input('range') : '30d';

        $links = ShortLink::query()->search($search)->latest()->get();

        $selected = $request->filled('link')
            ? ShortLink::find($request->input('link'))
            : $links->first();

        return Inertia::render('links/index', [
            'links' => $links,
            'selected' => $selected,
            'stats' => $selected ? $stats->execute($selected, $range) : null,
            'filters' => ['search' => $search, 'range' => $range],
            'shortBase' => rtrim((string) config('shortlinks.base_url'), '/'),
        ]);
    }

    public function store(StoreShortLinkRequest $request, CreateShortLink $create): RedirectResponse
    {
        $link = $create->execute($request->validated());

        return redirect()->route('links.index', ['link' => $link->id])->with('success', 'Short link created.');
    }

    public function update(UpdateShortLinkRequest $request, ShortLink $shortLink, UpdateShortLink $update): RedirectResponse
    {
        $update->execute($shortLink, $request->validated());

        return redirect()->route('links.index', ['link' => $shortLink->id])->with('success', 'Short link updated.');
    }

    public function toggle(ShortLink $shortLink, ToggleShortLink $toggle): RedirectResponse
    {
        $toggle->execute($shortLink);

        return redirect()->route('links.index', ['link' => $shortLink->id])
            ->with('success', $shortLink->is_active ? 'Link is live again.' : 'Link turned off.');
    }

    public function destroy(ShortLink $shortLink, DeleteShortLink $delete): RedirectResponse
    {
        $delete->execute($shortLink);

        return redirect()->route('links.index')->with('success', 'Short link deleted.');
    }
}
