<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Note;
use App\Models\Tag;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(): \Inertia\Response
    {
        $user = auth()->user();

        return Inertia::render('Dashboard', [
            'stats' => [
                'notes_count' => Note::count(),
                'tags_count' => Tag::count(),
                'events_count' => Event::count(),
                'recent_notes' => Note::query()
                    ->orderBy('updated_at', 'desc')
                    ->limit(5)
                    ->get(['id', 'name', 'updated_at']),
            ],
        ]);
    }
}
