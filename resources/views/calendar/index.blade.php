<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar</title>
    
    {{-- CSRF Token --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- Tailwind CSS --}}
    <script src="https://cdn.tailwindcss.com"></script>
    
    {{-- FullCalendar Core and Plugins --}}
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.8/index.global.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@6.1.8/index.global.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/interaction@6.1.8/index.global.min.js'></script>

    <style>
        body {
            margin: 0;
            padding: 1rem;
            background-color: #f3f4f6;
        }
        #calendar {
            background: white;
            padding: 1rem;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }
        .modal {
            transition: opacity 0.25s ease;
        }
        .modal-active {
            overflow-x: hidden;
            overflow-y: visible !important;
        }
    </style>
</head>
<body>
    <div class="max-w-7xl mx-auto">
        <div class="mb-4">
            <h1 class="text-2xl font-bold text-gray-800">Event Calendar</h1>
        </div>
        <div id="calendar"></div>
    </div>

    {{-- Event Modal --}}
    <div id="eventModal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center">
        <div class="modal-overlay absolute w-full h-full bg-gray-900 opacity-50"></div>
        
        <div class="modal-container bg-white w-11/12 md:max-w-md mx-auto rounded shadow-lg z-50 overflow-y-auto">
            <div class="modal-content py-4 text-left px-6">
                <div class="flex justify-between items-center pb-3">
                    <p class="text-xl font-bold" id="modalTitle">Add Event</p>
                    <button class="modal-close cursor-pointer z-50">×</button>
                </div>

                <form id="eventForm">
                    <input type="hidden" id="eventId">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="title">Title</label>
                        <input type="text" id="title" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="start">Start</label>
                        <input type="datetime-local" id="start" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="end">End</label>
                        <input type="datetime-local" id="end" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-4 bg-blue-500 p-3 rounded-lg text-white hover:bg-blue-400 mr-2">Save</button>
                        <button type="button" class="modal-close px-4 bg-gray-500 p-3 rounded-lg text-white hover:bg-gray-400">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                plugins: [ 'dayGrid', 'interaction' ],
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: ''
                },
                events: {!! $eventsJson !!},
                editable: true,
                selectable: true,
                selectMirror: true,
                dayMaxEvents: true,

            // Add new event on date selection
            select: function(info) {
                document.getElementById('eventId').value = '';
                document.getElementById('title').value = '';
                document.getElementById('start').value = info.startStr.slice(0, 16); // Format for datetime-local
                document.getElementById('end').value = info.endStr.slice(0, 16);
                modalTitle.textContent = 'Add Event';
                deleteButton.classList.add('hidden');
                openModal();
            },

            // Edit event on click
            eventClick: function(info) {
                const event = info.event;
                document.getElementById('eventId').value = event.id;
                document.getElementById('title').value = event.title;
                document.getElementById('start').value = event.start.toISOString().slice(0, 16);
                document.getElementById('end').value = event.end ? event.end.toISOString().slice(0, 16) : '';
                modalTitle.textContent = 'Edit Event';
                deleteButton.classList.remove('hidden');
                openModal();
            },

            // Update event on drag/resize
            eventDrop: async function(info) {
                const event = info.event;
                try {
                    const response = await fetch(`/events/${event.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            title: event.title,
                            start: event.start.toISOString(),
                            end: event.end ? event.end.toISOString() : null
                        })
                    });

                    if (!response.ok) {
                        info.revert();
                        throw new Error('Failed to update event');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Failed to update event. Changes reverted.');
                }
            }
        });

        calendar.render();
    </script>
</body>
</html>
