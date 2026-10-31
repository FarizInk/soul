<?php

namespace App\Http\Controllers\Web;

use App\Actions\TempUpload\GetShortlink;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FileShareController extends Controller
{
    /**
     * Display the file share page for a shortlink (public, no auth required)
     */
    public function show(Request $request, string $code)
    {
        try {
            $result = (new GetShortlink)->execute($code);

            return Inertia::render('file-share/index', [
                'shortlinkCode' => $result['shortlink_code'],
                'files' => $result['files'],
                'expiresAt' => $result['expires_at'] ?? null,
            ]);
        } catch (ModelNotFoundException $e) {
            // Same page, empty: it explains the link expired instead of a bare 404.
            return Inertia::render('file-share/index', [
                'shortlinkCode' => $code,
                'files' => [],
                'expiresAt' => null,
            ])->toResponse($request)->setStatusCode(404);
        } catch (\Exception $e) {
            abort(500, 'Failed to load files');
        }
    }
}
