<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class EventSeeder extends Seeder
{
    public function run()
    {
        // Create a test event for today
        Event::create([
            'title' => 'Test Event',
            'description' => 'This is a test event',
            'start' => Carbon::now()->setTime(10, 0),
            'end' => Carbon::now()->setTime(12, 0),
            'color' => '#3788d8',
            'category' => 'meeting'
        ]);

        // Create a test event for tomorrow
        Event::create([
            'title' => 'Another Test Event',
            'description' => 'This is another test event',
            'start' => Carbon::tomorrow()->setTime(14, 0),
            'end' => Carbon::tomorrow()->setTime(16, 0),
            'color' => '#38b000',
            'category' => 'task'
        ]);
    }
}