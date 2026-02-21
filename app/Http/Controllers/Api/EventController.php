<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::query()->orderBy('date')->paginate(10);

        return response()->json($events);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
            'every' => ['nullable', 'in:daily,weekly,monthly,yearly,weekdays,weekends'],
            'reminder_at' => ['nullable', 'date'],
            'reminder_type' => ['nullable', 'in:email,push,notification'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_all_day' => ['boolean'],
            'priority' => ['in:low,normal,high,urgent'],
            'status' => ['in:upcoming,ongoing,completed,cancelled'],
            'color' => ['nullable', 'hex_color', 'max:7'],
        ]);

        $event = Event::query()->create($validated);

        return response()->json($event, 201);
    }

    public function show(Event $event): JsonResponse
    {
        $event->load(['tags', 'files']);
        return response()->json($event);
    }

    public function update(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
            'every' => ['nullable', 'in:daily,weekly,monthly,yearly,weekdays,weekends'],
            'reminder_at' => ['nullable', 'date'],
            'reminder_type' => ['nullable', 'in:email,push,notification'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_all_day' => ['boolean'],
            'priority' => ['in:low,normal,high,urgent'],
            'status' => ['in:upcoming,ongoing,completed,cancelled'],
            'color' => ['nullable', 'hex_color', 'max:7'],
        ]);

        $event->update($validated);

        return response()->json($event);
    }

    public function destroy(Event $event): JsonResponse
    {
        $event->tags()->detach();
        $event->delete();

        return response()->json(null, 204);
    }
}
