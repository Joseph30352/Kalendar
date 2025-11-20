<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /**
     * Display the calendar with events.
     *
     * @return \Illuminate\View\View
     */
    public function index(): View
    {
        // Fetch all events and map to objects with title, start, end keys
        $events = Event::all()->map(function (Event $e) {
            return [
                'id' => $e->id,
                'title' => $e->title,
                'description' => $e->description,
                'start' => $e->start ? $e->start->toIso8601String() : null,
                'end' => $e->end ? $e->end->toIso8601String() : null,
                'color' => $e->color,
                'category' => $e->category,
                // Add event dot if no color specified
                'backgroundColor' => $e->color ?? '#3788d8',
                'borderColor' => $e->color ?? '#3788d8',
            ];
        });

        // Convert to JSON array and pass to view
        $eventsJson = $events->values()->toJson();

        return view('calendar.index', ['eventsJson' => $eventsJson]);
    }

    /**
     * Store a new event.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start' => 'required|date',
            'end' => 'nullable|date|after:start',
            'color' => 'nullable|string|max:20',
            'category' => 'nullable|string|max:255',
        ]);

        $event = Event::create($validated);

        return response()->json([
            'id' => $event->id,
            'title' => $event->title,
            'start' => $event->start->toIso8601String(),
            'end' => $event->end ? $event->end->toIso8601String() : null,
        ]);
    }

    /**
     * Update the specified event.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'start' => 'required|date',
            'end' => 'nullable|date|after:start',
        ]);

        $event->update($validated);

        return response()->json([
            'id' => $event->id,
            'title' => $event->title,
            'start' => $event->start->toIso8601String(),
            'end' => $event->end ? $event->end->toIso8601String() : null,
        ]);
    }

    /**
     * Remove the specified event.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Event $event): JsonResponse
    {
        $event->delete();
        return response()->json(['success' => true]);
    }
}
