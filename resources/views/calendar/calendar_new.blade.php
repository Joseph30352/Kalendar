<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Calendar</title>
    
    {{-- CSRF Token --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- Tailwind CSS --}}
    <script src="https://cdn.tailwindcss.com"></script>
    
    {{-- FullCalendar --}}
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
            min-height: 700px;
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
        @media (max-width: 640px) {
            body {
                padding: 0.5rem;
            }
            #calendar {
                padding: 0.5rem;
                min-height: 500px;
            }
            .fc-header-toolbar {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container mx-auto max-w-7xl">
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Event Calendar</h1>
            <button onclick="openNewEventModal()" class="w-full sm:w-auto bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Add Event
            </button>
        </div>
        <div id="calendar" class="bg-white rounded-lg shadow-md"></div>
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

                <form id="eventForm" class="space-y-4">
                    <input type="hidden" id="eventId">
                    <input type="hidden" id="selectedDate">
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="title">Event Title</label>
                        <input type="text" id="title" name="title" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Enter event title" required>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="startTime">Start Time</label>
                            <input type="time" id="startTime" name="startTime"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                required>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="endTime">End Time</label>
                            <input type="time" id="endTime" name="endTime"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Date</label>
                        <input type="date" id="eventDate" name="eventDate"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-100"
                            readonly>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" onclick="closeModal()" 
                            class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" 
                            class="px-4 py-2 text-white bg-blue-500 rounded-lg hover:bg-blue-600 transition-colors">
                            Save Event
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: ''
                },
                events: {!! $eventsJson !!},
                height: 'auto',
                editable: true,
                selectable: true,
                selectMirror: true,
                dateClick: function(info) {
                    // When a date is clicked, open modal with that date pre-filled
                    document.getElementById('eventDate').value = info.dateStr;
                    document.getElementById('startTime').value = '09:00';
                    document.getElementById('endTime').value = '10:00';
                    openModal();
                }
            });

            calendar.render();

            // Modal Functions
            window.openModal = function() {
                document.getElementById('eventModal').classList.remove('hidden');
                document.getElementById('errorMessage').classList.add('hidden');
            }

            window.closeModal = function() {
                document.getElementById('eventModal').classList.add('hidden');
                document.getElementById('eventForm').reset();
                document.getElementById('errorMessage').classList.add('hidden');
            }

            window.openNewEventModal = function() {
                // Set default date to today
                const today = new Date().toISOString().split('T')[0];
                document.getElementById('eventDate').value = today;
                document.getElementById('startTime').value = '09:00';
                document.getElementById('endTime').value = '10:00';
                openModal();
            }

            // Form submission
            document.getElementById('eventForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const date = document.getElementById('eventDate').value;
                const startTime = document.getElementById('startTime').value;
                const endTime = document.getElementById('endTime').value;

                const eventData = {
                    title: document.getElementById('title').value,
                    start: `${date}T${startTime}`,
                    end: `${date}T${endTime}`
                };

                try {
                    const response = await fetch('/events', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(eventData)
                    });

                    if (!response.ok) {
                        throw new Error('Failed to save event');
                    }

                    const savedEvent = await response.json();
                    calendar.addEvent(savedEvent);
                    closeModal();
                } catch (error) {
                    console.error('Error:', error);
                    const errorMessage = document.getElementById('errorMessage');
                    errorMessage.textContent = 'Failed to save event. Please try again.';
                    errorMessage.classList.remove('hidden');
                }
            });
        });
    </script>
</body>
</html>