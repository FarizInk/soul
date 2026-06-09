<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SummarizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SummarizerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('summarizer/index');
    }

    public function summarize(Request $request, SummarizerService $summarizer): Response|RedirectResponse
    {
        $request->validate([
            'url' => 'required|url|max:2048',
        ]);

        $result = $summarizer->summarizeUrl($request->input('url'));

        if (! $result['success']) {
            return back()->with('error', $result['error']);
        }

        return Inertia::render('summarizer/index', [
            'summary' => $result,
        ]);
    }
}
