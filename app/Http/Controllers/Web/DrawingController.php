<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drawing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DrawingController extends Controller
{
    public function index()
    {
        $drawings = Drawing::where('user_id', Auth::id())
            ->select(['id', 'title', 'thumbnail', 'is_public', 'updated_at', 'created_at'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('excalidraw.index', ['drawings' => $drawings]);
    }

    public function create()
    {
        return view('excalidraw.editor');
    }

    public function edit(Drawing $drawing)
    {
        if ($drawing->user_id !== Auth::id()) {
            abort(403);
        }

        return view('excalidraw.editor', ['drawing' => $drawing]);
    }

    public function show(Request $request, Drawing $drawing)
    {
        if (! $drawing->is_public) {
            abort(404);
        }

        return view('excalidraw.share', ['drawing' => $drawing]);
    }
}
