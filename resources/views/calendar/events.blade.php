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
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-6">Event Calendar</h1>
        <div id="calendar" class="bg-white rounded-lg shadow-md"></div>
    </div>

    {{-- Event Actions Modal --}}
    <div id="eventActionsModal" class="modal hidden fixed inset-0 overflow-y-auto h-full w-full" style="background-color: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white w-full max-w-md p-6 rounded-lg shadow-xl relative">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-gray-900">Events on <span id="selectedDateDisplay"></span></h3>
                    <button onclick="closeModal('eventActionsModal')" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <div id="eventsList" class="space-y-4 mb-6">
                    <!-- Events will be dynamically inserted here -->
                </div>

                <div class="border-t pt-4">
                    <button onclick="showAddEventModal()" class="w-full py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                        Add New Event
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Add/Edit Event Modal --}}
    <div id="eventFormModal" class="modal hidden fixed inset-0 overflow-y-auto h-full w-full" style="background-color: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white w-full max-w-md p-6 rounded-lg shadow-xl relative">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-gray-900" id="eventFormTitle">Add Event</h3>
                    <button onclick="closeModal('eventFormModal')" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>
                
                <div id="formErrorMessage" class="hidden mb-4 p-4 rounded-lg bg-red-100 text-red-700"></div>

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
                        <button type="button" onclick="closeModal('eventFormModal')" 
                            class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" id="submitButton"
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
                    const clickedDate = info.dateStr;
                    const eventsOnDay = calendar.getEvents().filter(event => {
                        const eventDate = event.start.toISOString().split('T')[0];
                        return eventDate === clickedDate;
                    });

                    showEventActions(clickedDate, eventsOnDay);
                }
            });

            calendar.render();

            // Modal Functions
            window.openModal = function(modalId) {
                document.getElementById(modalId).classList.remove('hidden');
            }

            window.closeModal = function(modalId) {
                document.getElementById(modalId).classList.add('hidden');
                if (modalId === 'eventFormModal') {
                    document.getElementById('eventForm').reset();
                    document.getElementById('formErrorMessage').classList.add('hidden');
                }
            }

            window.showEventActions = function(date, events) {
                const eventsListEl = document.getElementById('eventsList');
                document.getElementById('selectedDateDisplay').textContent = new Date(date).toLocaleDateString();
                
                // Store selected date for new events
                window.selectedDate = date;
                
                // Clear previous events
                eventsListEl.innerHTML = '';

                // Add each event to the list
                events.forEach(event => {
                    const eventEl = document.createElement('div');
                    eventEl.className = 'p-4 bg-gray-50 rounded-lg';
                    eventEl.innerHTML = `
                        <div class="flex justify-between items-center">
                            <div>
                                <h4 class="font-bold">${event.title}</h4>
                                <p class="text-sm text-gray-600">
                                    ${event.start.toLocaleTimeString()} - ${event.end ? event.end.toLocaleTimeString() : 'No end time'}
                                </p>
                            </div>
                            <div class="space-x-2">
                                <button onclick="editEvent('${event.id}')" 
                                    class="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600">
                                    Edit
                                </button>
                                <button onclick="deleteEvent('${event.id}')" 
                                    class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600">
                                    Delete
                                </button>
                            </div>
                        </div>
                    `;
                    eventsListEl.appendChild(eventEl);
                });

                openModal('eventActionsModal');
            }

            // Show Add Event Modal
            window.showAddEventModal = function() {
                document.getElementById('eventId').value = '';
                document.getElementById('title').value = '';
                document.getElementById('eventDate').value = window.selectedDate;
                document.getElementById('startTime').value = '09:00';
                document.getElementById('endTime').value = '10:00';
                document.getElementById('eventFormTitle').textContent = 'Add Event';
                document.getElementById('submitButton').textContent = 'Save Event';
                
                closeModal('eventActionsModal');
                openModal('eventFormModal');
            }

            // Edit Event Function
            window.editEvent = function(eventId) {
                const event = calendar.getEventById(eventId);
                if (!event) return;

                document.getElementById('eventId').value = eventId;
                document.getElementById('title').value = event.title;
                document.getElementById('eventDate').value = event.start.toISOString().split('T')[0];
                document.getElementById('startTime').value = event.start.toISOString().split('T')[1].substring(0, 5);
                document.getElementById('endTime').value = event.end ? event.end.toISOString().split('T')[1].substring(0, 5) : '';
                document.getElementById('eventFormTitle').textContent = 'Edit Event';
                document.getElementById('submitButton').textContent = 'Update Event';

                closeModal('eventActionsModal');
                openModal('eventFormModal');
            }

            // Delete Event Function
            window.deleteEvent = async function(eventId) {
                if (!confirm('Are you sure you want to delete this event?')) return;

                try {
                    const response = await fetch(`/events/${eventId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });

                    if (!response.ok) throw new Error('Failed to delete event');

                    const event = calendar.getEventById(eventId);
                    if (event) event.remove();
                    closeModal('eventActionsModal');
                } catch (error) {
                    console.error('Error:', error);
                    alert('Failed to delete event. Please try again.');
                }
            }

            // Event Form Submission
            document.getElementById('eventForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const eventId = document.getElementById('eventId').value;
                const date = document.getElementById('eventDate').value;
                const startTime = document.getElementById('startTime').value;
                const endTime = document.getElementById('endTime').value;

                const eventData = {
                    title: document.getElementById('title').value,
                    start: `${date}T${startTime}`,
                    end: `${date}T${endTime}`
                };

                try {
                    const method = eventId ? 'PUT' : 'POST';
                    const url = eventId ? `/events/${eventId}` : '/events';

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
                    closeModal('eventFormModal');
                } catch (error) {
                    console.error('Error:', error);
                    const errorMessage = document.getElementById('formErrorMessage');
                    errorMessage.textContent = 'Failed to save event. Please try again.';
                    errorMessage.classList.remove('hidden');
                }
            });
        });
    </script>
</body>
</html>