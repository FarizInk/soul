<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EventController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $events = Event::query()
            ->with(['tags'])
            ->when($request->has('search'), fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->orderBy('start_date', 'asc')
            ->paginate(10);

        return Inertia::render('events/index', [
            'events' => $events->items(),
        ]);
    }

    public function create(): \Inertia\Response
    {
        return Inertia::render('events/create');
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'location' => ['nullable', 'string', 'max:255'],
            'tag_ids' => ['array', 'array'],
        ]);

        $event = Event::query()->create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'location' => $validated['location'],
        ]);

        if ($request->has('tag_ids')) {
            $event->tags()->sync($validated['tag_ids']);
        }

        return redirect()->route('events.index')->with('success', 'Event created successfully.');
    }

    public function show(Event $event): \Inertia\Response
    {
        $event->load(['tags']);

        return Inertia::render('events/show', [
            'event' => $event,
        ]);
    }

    public function edit(Event $event): \Inertia\Response
    {
        $event->load(['tags']);

        return Inertia::render('events/edit', [
            'event' => $event,
        ]);
    }

    public function update(Request $request, Event $event): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'title' => ['string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'location' => ['nullable', 'string', 'max:255'],
            'tag_ids' => ['array', 'array'],
        ]);

        $event->update([
            'title' => $validated['title'] ?? $event->title,
            'description' => $validated['description'] ?? $event->description,
            'start_date' => $validated['start_date'] ?? $event->start_date,
            'end_date' => $validated['end_date'] ?? $event->end_date,
            'location' => $validated['location'] ?? $event->location,
        ]);

        if ($request->has('tag_ids')) {
            $event->tags()->sync($validated['tag_ids']);
        }

        return redirect()->route('events.index')->with('success', 'Event updated successfully.');
    }

    public function destroy(Event $event): \Symfony\Component\HttpFoundation\Response
    {
        $event->tags()->detach();
        $event->delete();

        return redirect()->route('events.index')->with('success', 'Event deleted successfully.');
    }
}
