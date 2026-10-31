<?php

namespace App\Http\Controllers\Web;

use App\Actions\Search\SearchEverything;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Command palette search (session auth, JSON). */
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'scope' => ['nullable', 'string'],
        ]);

        return response()->json(
            (new SearchEverything)->execute((string) $request->input('q', ''), (string) $request->input('scope', 'all')),
        );
    }
}
