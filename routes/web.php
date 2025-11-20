<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CalendarController;

// Redirect root to calendar
Route::get('/', function () {
    return redirect()->route('calendar.index');
});

// Calendar routes
Route::get('/calendar', function() {
    $events = \App\Models\Event::all()->map(function ($event) {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'start' => $event->start->toIso8601String(),
            'end' => $event->end ? $event->end->toIso8601String() : null,
            'color' => $event->color ?? '#3788d8'
        ];
    });
    return view('calendar.events', ['eventsJson' => $events->toJson()]);
})->name('calendar.index');
Route::post('/events', [CalendarController::class, 'store'])->name('events.store');
Route::put('/events/{event}', [CalendarController::class, 'update'])->name('events.update');
Route::delete('/events/{event}', [CalendarController::class, 'destroy'])->name('events.destroy');
