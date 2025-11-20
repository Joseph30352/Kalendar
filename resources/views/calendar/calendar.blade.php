<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Calendar</title>

    {{-- Tailwind CSS --}}
    <script src="https://cdn.tailwindcss.com"></script>

    {{-- FullCalendar --}}
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>

    <style>
        body {
            margin: 0;
            padding: 20px;
            background-color: #f3f4f6;
        }
        #calendar {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            max-width: 1200px;
            margin: 0 auto;
        }
        .modal {
            transition: all 0.3s ease-out;
        }
        .modal.hidden {
            opacity: 0;
            visibility: hidden;
        }
        .modal:not(.hidden) {
            opacity: 1;
            visibility: visible;
        }
    </style>
</head>
<body>
    <div class="container mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Event Calendar</h1>
            <button onclick="openNewEventModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Add Event
            </button>
        </div>
        <div id="calendar" class="bg-white rounded-lg shadow overflow-hidden"></div>
    </div>

    {{-- Event Modal --}}
    <div id="eventModal" class="modal hidden fixed inset-0 overflow-y-auto h-full w-full" style="background-color: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white w-full max-w-md p-6 rounded-lg shadow-xl relative">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-gray-900" id="modalTitle">Add Event</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>
                <div id="errorMessage" class="hidden mb-4 p-4 rounded-lg bg-red-100 text-red-700"></div>
                <form id="eventForm">
                    <input type="hidden" id="eventId">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="title">Event Title</label>
                        <input type="text" id="title" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="start">Start Date & Time</label>
                        <input type="datetime-local" id="start" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="end">End Date & Time</label>
                        <input type="datetime-local" id="end" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Wait for the DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Get the calendar element
            var calendarEl = document.getElementById('calendar');
            
            // Initialize the calendar
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: ''
                },
                events: {!! $eventsJson !!},
                height: 800,
                editable: true,
                selectable: true,
                select: function(info) {
                    document.getElementById('eventId').value = '';
                    document.getElementById('title').value = '';
                    document.getElementById('start').value = info.startStr.slice(0, 16);
                    document.getElementById('end').value = info.endStr.slice(0, 16);
                    openModal();
                },
                eventClick: function(info) {
                    document.getElementById('eventId').value = info.event.id;
                    document.getElementById('title').value = info.event.title;
                    document.getElementById('start').value = info.event.start.toISOString().slice(0, 16);
                    document.getElementById('end').value = info.event.end ? info.event.end.toISOString().slice(0, 16) : '';
                    openModal();
                }
            });

            // Render the calendar
            calendar.render();

            // Form submission handler
            document.getElementById('eventForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const eventData = {
                    title: document.getElementById('title').value,
                    start: document.getElementById('start').value,
                    end: document.getElementById('end').value || null
                };

                const eventId = document.getElementById('eventId').value;
                const method = eventId ? 'PUT' : 'POST';
                const url = eventId ? `/events/${eventId}` : '/events';

                try {
                    const response = await fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(eventData)
                    });

                    if (!response.ok) throw new Error('Failed to save event');

                    const savedEvent = await response.json();
                    
                    if (eventId) {
                        const existingEvent = calendar.getEventById(eventId);
                        if (existingEvent) existingEvent.remove();
                    }
                    
                    calendar.addEvent(savedEvent);
                    closeModal();
                } catch (error) {
                    console.error('Error:', error);
                    alert('Failed to save event. Please try again.');
                }
            });
        });

        // Modal functions
        function openModal() {
            document.getElementById('eventModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('eventModal').classList.add('hidden');
            document.getElementById('eventForm').reset();
        }
    </script>
</body>
</html>