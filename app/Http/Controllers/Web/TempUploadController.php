<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Metadata;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TempUploadController extends Controller
{
    /**
     * Display temp upload management page (admin only)
     */
    public function index(Request $request)
    {
        // Get recent temp uploads for admin view
        $recentUploads = Metadata::where('name', 'temp-file')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'data' => $item->data,
                    'created_at' => $item->created_at->toIso8601String(),
                    'expires_at' => isset($item->data['expires_at']) && $item->data['expires_at'] instanceof Carbon
                        ? $item->data['expires_at']->toIso8601String()
                        : ($item->data['expires_at'] ?? null),
                ];
            });

        // Get recent shortlinks for admin view
        $recentShortlinks = Metadata::where('name', 'temp-shortlink')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'shortlink_code' => $item->data['shortlink_code'] ?? null,
                    'file_ids' => $item->data['file_ids'] ?? [],
                    'shortlink_url' => $item->data['shortlink_code'] ? url('/files/'.$item->data['shortlink_code']) : null,
                    'created_at' => $item->created_at->toIso8601String(),
                    'expires_at' => isset($item->data['expires_at']) && $item->data['expires_at'] instanceof Carbon
                        ? $item->data['expires_at']->toIso8601String()
                        : ($item->data['expires_at'] ?? null),
                ];
            });

        return Inertia::render('temp-upload/index', [
            'recentUploads' => $recentUploads,
            'recentShortlinks' => $recentShortlinks,
        ]);
    }
}
