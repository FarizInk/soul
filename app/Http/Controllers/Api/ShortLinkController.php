<?php

namespace App\Http\Controllers\Api;

use App\Actions\ShortLink\CreateShortLink;
use App\Actions\ShortLink\DeleteShortLink;
use App\Actions\ShortLink\GetShortLinkStats;
use App\Actions\ShortLink\ToggleShortLink;
use App\Actions\ShortLink\UpdateShortLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShortLink\StoreShortLinkRequest;
use App\Http\Requests\ShortLink\UpdateShortLinkRequest;
use App\Models\ShortLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ShortLinkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $links = ShortLink::query()
            ->search($request->string('search')->toString())
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return response()->json($links);
    }

    public function store(StoreShortLinkRequest $request, CreateShortLink $create): JsonResponse
    {
        return response()->json($create->execute($request->validated()), 201);
    }

    public function show(ShortLink $shortLink): JsonResponse
    {
        return response()->json($shortLink);
    }

    public function update(UpdateShortLinkRequest $request, ShortLink $shortLink, UpdateShortLink $update): JsonResponse
    {
        return response()->json($update->execute($shortLink, $request->validated()));
    }

    public function toggle(ShortLink $shortLink, ToggleShortLink $toggle): JsonResponse
    {
        return response()->json($toggle->execute($shortLink));
    }

    public function destroy(ShortLink $shortLink, DeleteShortLink $delete): Response
    {
        $delete->execute($shortLink);

        return response()->noContent();
    }

    public function stats(Request $request, ShortLink $shortLink, GetShortLinkStats $stats): JsonResponse
    {
        return response()->json($stats->execute(
            $shortLink,
            $request->string('range', '30d')->toString(),
            $request->boolean('include_bots'),
        ));
    }
}
