// public/assets/js/crud.js

    
    // Configure Alertify (Optional but recommended for better look/feel)
    alertify.set('notifier','position', 'top-right');
    alertify.set('notifier','delay', 3);

    /**
     * Reusable Alertify Confirmation function using Bootstrap themes.
     * @param {string} title - The title of the dialog.
     * @param {string} message - The message content (can contain HTML/Markdown).
     * @param {string} style - Bootstrap color variant ('primary', 'success', 'danger', 'warning', 'info', etc.)
     * @param {function} onOk - Callback for OK/Confirm.
     * @param {function} onCancel - Optional callback for Cancel.
     */
    function customAlertifyConfirm(title, message, style, onOk, onCancel) {
        const cancelCallback = onCancel || function() { alertify.message('Operation cancelled.'); };
    
        // determine ok label
        let okLabel = 'Confirm';
        if (style === 'danger') okLabel = 'Yes, Delete';
        else if (style === 'warning') okLabel = 'Yes, Proceed';
        else if (style === 'info') okLabel = 'Okay';
    
        // --- Save current theme defaults (if available) ---
        const hasDefaults = !!(alertify && alertify.defaults && alertify.defaults.theme);
        const prevOk = hasDefaults ? alertify.defaults.theme.ok : undefined;
        const prevCancel = hasDefaults ? alertify.defaults.theme.cancel : undefined;
    
        // --- Set temporary theme classes to be used when dialog is created ---
        if (hasDefaults) {
            alertify.defaults.theme.ok = `ajs-ok btn btn-${style}`;          // ensures .ajs-ok exists and has Bootstrap btn
            alertify.defaults.theme.cancel = 'ajs-cancel btn btn-secondary me-2';
        } else {
            // Fallback for older/different versions: set glossary labels (keeps text only)
            // We'll still attempt to set classes after creation if needed.
        }
    
        // Create the dialog (Alertify will use the theme we just set)
        const dialog = alertify.confirm(title, message, onOk, cancelCallback)
            .set('labels', { ok: okLabel, cancel: 'Cancel' })
            .set({ reverseButtons: true, movable: false });
    
        // Restore previous defaults immediately so other dialogs aren't affected
        if (hasDefaults) {
            alertify.defaults.theme.ok = prevOk;
            alertify.defaults.theme.cancel = prevCancel;
        }
    
        // Optional: ensure header/body classes — try immediate patch (should be OK because buttons already have classes)
        const root = dialog && dialog.elements && dialog.elements.root;
        if (root) {
            const header = root.querySelector('.ajs-header');
            const body = root.querySelector('.ajs-body');
            if (header) header.classList.add('text-start');
            if (body) body.classList.add('text-start');
        } else {
            // If root isn't present synchronously (rare), attach a small observer that patches only header/body,
            // but buttons are already themed so visual flicker won't occur:
            const mo = new MutationObserver((mutations, obs) => {
                if (dialog && dialog.elements && dialog.elements.root) {
                    const r = dialog.elements.root;
                    const header = r.querySelector('.ajs-header');
                    const body = r.querySelector('.ajs-body');
                    if (header) header.classList.add('text-start');
                    if (body) body.classList.add('text-start');
                    obs.disconnect();
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
            // disconnect on close just in case
            dialog.set('onclose', function() { mo.disconnect(); });
        }
    
        // return dialog if caller needs its
        return dialog;
    }
// $(document).ready(function() {
//     // 1. Initialize DataTables
//     const productTable = $('#productTable').DataTable({
//         "processing": true,
//         "serverSide": true,
//         "ajax": {
//             "url": "src/handlers/crud_ajax.php",
//             "type": "POST",
//             "data": { action: 'read' } // Specify the action for READ
//         },
//         "columns": [
//             { "data": "id" },
//             { "data": "product_name" },
//             { "data": "price_formatted" }, // Using the formatted price from PHP
//             { "data": "stock" },
//             { 
//                 "data": null,
//                 "defaultContent": `
//                     <button class='edit btn btn-sm btn-info me-1' data-bs-toggle='modal' data-bs-target='#productModal'><i class="fas fa-edit"></i> Edit</button>
//                     <button class='delete btn btn-sm btn-danger'><i class="fas fa-trash"></i> Delete</button>`
//             }
//         ]
//     });

//     // Get the Bootstrap Modal instance
//     const productModal = new bootstrap.Modal(document.getElementById('productModal'));


//     // --- C (Create) Setup ---
//     $('#addProductBtn').on('click', function() {
//         $('#productForm')[0].reset(); // Clear form
//         $('#product_id').val(''); // Clear ID for CREATE mode
//         $('#productModalLabel').text('Add New Product');
//         $('#productForm input[name="action"]').val('create'); // Set action to CREATE
//     });

//     // --- U (Update) Setup - Load data into modal ---
//     $('#productTable tbody').on('click', '.edit', function() {
//         const data = productTable.row($(this).parents('tr')).data();
        
//         // Populate form fields
//         $('#product_id').val(data.id);
//         $('#product_name').val(data.product_name);
//         $('#price').val(data.price);
//         $('#stock').val(data.stock);
//         $('#description').val(data.description);
        
//         $('#productModalLabel').text('Edit Product (ID: ' + data.id + ')');
//         $('#productForm input[name="action"]').val('update'); // Set action to UPDATE
//     });

//     // --- C & U (Save) Handler ---
//     $('#productForm').on('submit', function(e) {
//         e.preventDefault();
//         const action = $('#productForm input[name="action"]').val();
//         const formData = $(this).serializeArray();
//         formData.push({ name: 'action', value: action }); // Ensure action is always included

//         $.ajax({
//             url: 'src/handlers/crud_ajax.php',
//             type: 'POST',
//             data: formData,
//             dataType: 'json',
//             success: function(response) {
//                 if (response.status === 'success') {
//                     productModal.hide(); // Close modal
//                     productTable.ajax.reload(null, false); // Reload DataTables without changing page
//                     alertify.success(response.message); 
//                 } else {
//                     alertify.error('Error saving data: ' + response.message);
//                 }
//             },
//             error: function(xhr, status, error) {
//                 console.error("AJAX Error:", status, error, xhr.responseText);
//                 alertify.error('An application error occurred during save.'); 
//             }
//         });
//     });


//     // --- D (Delete) Handler ---
//     $('#productTable tbody').on('click', '.delete', function() {
//         const data = productTable.row($(this).parents('tr')).data();
//         const productId = data.id;
//         const productName = data.product_name;

//         const title = 'Delete Product: ' + productName;
//         const message = 'Are you sure you want to **permanently delete** "' + productName + '" (ID: ' + productId + ')? This action cannot be undone.';

//         // Using the new custom function
//         customAlertifyConfirm(
//             title, 
//             message,
//             'danger', // Setting the style to 'danger' (red)
//             function() { // OK (Confirm) button action
//                 // User confirmed deletion, proceed with AJAX
//                 $.ajax({
//                     url: 'src/handlers/crud_ajax.php',
//                     type: 'POST',
//                     data: { id: productId, action: 'delete' },
//                     dataType: 'json',
//                     success: function(response) {
//                         if (response.status === 'success') {
//                             productTable.ajax.reload(null, false);
//                             alertify.success(response.message);
//                         } else {
//                             alertify.error('Error deleting data: ' + response.message);
//                         }
//                     },
//                     error: function() {
//                         alertify.error('An application error occurred during delete.');
//                     }
//                 });
//             }
//             // onCancel function is optional here, defaults to alertify.message('Operation cancelled.')
//         );
//     });
// });



//new js code

function formatDate(rawDate) {
    if (!rawDate) { return 'N/A'; }
    try {
        const date = new Date(rawDate);
        if (isNaN(date)) { return 'Invalid date'; }
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    } catch (e) {
        return 'Invalid date';
    }
}
function formatDateTime(rawDate) {
    if (!rawDate) { return 'N/A'; }
    try {
        const date = new Date(rawDate);
        if (isNaN(date)) { return 'Invalid date'; }
        const options = { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true };
        return date.toLocaleString('en-US', options);
    } catch (e) {
        return 'Invalid date';
    }
}


const {
    format,
    startOfMonth,
    endOfMonth,
    startOfWeek,
    endOfWeek,
    eachDayOfInterval,
    isSameMonth,
    isSameDay,
    addMonths,
    subMonths,
    parseISO
} = dateFns;


let currentCalendarDate = new Date();
let allTasks = []; // We will store tasks here to check against dates
let calendarItems = []; // tasks + events


$(document).ready(function() {
    // 1. Load data first, then render calendar
    fetchTasksForCalendar();

    // 2. Event Listeners for Next/Prev buttons
    $('#prevMonthBtn').click(function() {
        currentCalendarDate = subMonths(currentCalendarDate, 1);
        renderCalendar();
    });

    $('#nextMonthBtn').click(function() {
        currentCalendarDate = addMonths(currentCalendarDate, 1);
        renderCalendar();
    });
    
    // Optional: Refresh calendar when a new task is saved via your Modal
    $('#saveTaskBtn').click(function() {
        // slightly delay to allow DB update
        setTimeout(fetchTasksForCalendar, 500); 
    });
});

// Function to fetch all tasks (adjust URL to match your existing backend)
// function fetchTasksForCalendar() {
//     $.ajax({
//         url: 'src/handlers/tasks_ajax.php', // Ensure this points to your read endpoint
//         type: 'POST', 
//         data: { action: 'read_all' }, // You might need to adjust your PHP to handle 'read_all' or just 'read'
//         dataType: 'json',
//         success: function(response) {
//             // Assuming response is an array of objects: [{id:1, task_date: '2023-10-25', ...}]
//             // If response is wrapped (e.g., response.data), adjust accordingly:
//             allTasks = response.data || response; 
//             renderCalendar();
//         },
//         error: function(err) {
//             console.error("Failed to load tasks for calendar", err);
//         }
//     });
// }
function fetchTasksForCalendar() {
    $.ajax({
        url: 'src/handlers/tasks_ajax.php',
        type: 'POST',
        data: { action: 'read_all' },
        dataType: 'json',
        success: function(response) {
            calendarItems = response;
            renderCalendar();
        },
        error: function(err) {
            console.error("Failed to load calendar data", err);
        }
    });
}


function renderCalendar() {
    const grid = document.getElementById('calendarGrid');
    const monthLabel = document.getElementById('currentMonthLabel');
    
    // Clear previous grid
    grid.innerHTML = '';

    // Set Header Label (e.g., "October 2023")
    monthLabel.textContent = format(currentCalendarDate, 'MMMM yyyy');

    // Calculate start and end of the visible grid
    const monthStart = startOfMonth(currentCalendarDate);
    const monthEnd = endOfMonth(monthStart);
    const startDate = startOfWeek(monthStart); // Start from Sunday
    const endDate = endOfWeek(monthEnd);       // End at Saturday

    // Generate array of all days to show
    const dates = eachDayOfInterval({ start: startDate, end: endDate });

    dates.forEach(date => {
        const dayEl = document.createElement('div');
        dayEl.classList.add('calendar-day');
        
        // formatting
        const dayNumber = format(date, 'd');
        const dateString = format(date, 'yyyy-MM-dd');

        // Visual styles for non-current month days
        if (!isSameMonth(date, monthStart)) {
            dayEl.classList.add('empty');
        }
        // Highlight today
        if (isSameDay(date, new Date())) {
            dayEl.classList.add('today');
        }

        // HTML Content for the day
        let htmlContent = `<div>${dayNumber}</div>`;
        let eventParentElement = `<div class="allEventParent">`;

        // --- CHECK FOR TASKS & EVENTS ---
        const dayItems = calendarItems.filter(item => item.date === dateString);

        if (dayItems.length > 0) {

            const taskCount = dayItems.filter(i => i.type === 'task').length;
            const holidayCount = dayItems.filter(i => i.type === 'holiday').length;
            const academicCount = dayItems.filter(i => i.type === 'academic').length;

            // Visual markers
            
            if (holidayCount > 0) {
                eventParentElement += `<span class="badge bg-warning text-dark me-1 holiday">H</span>`;
            }
            if (academicCount > 0) {
                eventParentElement += `<span class="badge bg-success me-1 acad">A</span>`;
            }
            if (taskCount > 0) {
                eventParentElement += `<span class="task-count">${taskCount}</span>`;
            }
            htmlContent += (eventParentElement + `</div>`);

            // Tooltip / click details
            dayEl.onclick = () => {
                let html = '';

                if (holidayCount > 0) {
                    html += '<strong class="text-warning">Holiday</strong><br>';
                    dayItems
                        .filter(i => i.type === 'holiday')
                        .forEach(i => html += `• ${i.title} ${(i.description) ? `(${i.description})` : ''} <br>`);
                }

                if (academicCount > 0) {
                    html += '<strong class="text-success">Academic Event</strong><br>';
                    dayItems
                        .filter(i => i.type === 'academic')
                        .forEach(i => html += `• ${i.title} ${(i.description) ? `(${i.description})` : ''} <br>`);
                }

                if (taskCount > 0) {
                    html += '<strong class="text-primary">Accomplished task</strong><br>';
                    dayItems
                        .filter(i => i.type === 'task')
                        .forEach(i => html += `• ${i.title}<br>`);
                }

                alertify.alert(formatDate(dateString), html);
            };
        }


        dayEl.innerHTML = htmlContent;
        grid.appendChild(dayEl);
    });
}
$(document).ready(function() {
    alertify.set('notifier','position', 'top-right');
    alertify.set('notifier','delay', 3);

    const taskTable = $('#taskTable').DataTable({
        "processing": true,
        "serverSide": true,
        "order": [[2, 'desc']], // or 'asc'
        "ajax": {
            "url": "src/handlers/tasks_ajax.php",
            "type": "POST",
            "data": { action: 'read' }
        },
        "columns": [
            { "data": "id" },
            { "data": "task_description" },
            { "data": "task_date", "render": function(data) { return formatDate(data); } },
            { 
                "data": null,
                "defaultContent": `
                    <div class="btn-group">
                        <button type="button" class="btn btn-light rounded-1 btn-sm" data-bs-toggle="dropdown" aria-expanded="false">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-three-dots-vertical" viewBox="0 0 16 16">
                                <path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                            </svg>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="edit dropdown-item" href="#" data-bs-toggle='modal' data-bs-target='#taskModal'><i class="fas fa-edit"></i> Edit</a></li>
                            <li><a class="delete dropdown-item" href="#"><i class="fas fa-trash"></i> Delete</a></li>
                        </ul>
                    </div>`
            }
        ]
    });

    const taskModal = new bootstrap.Modal(document.getElementById('taskModal'));

    $('#addTaskBtn').on('click', function() {
        $('#taskForm')[0].reset();
        $('#task_id').val('');
        $('#taskModalLabel').text('Add Task');
        $('#taskForm input[name="action"]').val('create');
        resetTaskDescriptions();
        $('#task_date').val(dateFns.format(new Date(), 'yyyy-MM-dd'));
    });

    function resetTaskDescriptions(description = '') {
        $('#taskDescriptions').html(createDescriptionRow(description));
        updateDescriptionRemoveButtons();
    }

    function createDescriptionRow(description = '') {
        return `<div class="input-group mb-2 task-description-row">
            <input type="hidden" name="task_ids[]" class="task-id">
            <textarea name="task_descriptions[]" class="form-control task-description" rows="2" required></textarea>
            <button type="button" class="btn btn-outline-danger remove-description" aria-label="Remove description" title="Remove description">
                <i class="fas fa-trash"></i>
            </button>
        </div>`.replace('</textarea>', `${$('<div>').text(description).html()}</textarea>`);
    }

    function updateDescriptionRemoveButtons() {
        const rows = $('#taskDescriptions .task-description-row');
        rows.find('.remove-description').prop('disabled', rows.length === 1);
    }

    $('#addDescriptionBtn').on('click', function() {
        $('#taskDescriptions').append(createDescriptionRow());
        updateDescriptionRemoveButtons();
        $('#taskDescriptions .task-description').last().trigger('focus');
    });

    $('#taskDescriptions').on('click', '.remove-description', function() {
        $(this).closest('.task-description-row').remove();
        updateDescriptionRemoveButtons();
    });

    $('#taskTable tbody').on('click', '.edit', function() {
        const data = taskTable.row($(this).parents('tr')).data();
        $('#task_id').val(data.id);
        $('#task_date').val(data.task_date);
        $('#taskForm input[name="original_task_date"]').remove();
        $('<input>', {
            type: 'hidden',
            name: 'original_task_date',
            value: data.task_date
        }).appendTo('#taskForm');
        $('#taskModalLabel').text('Edit Task (ID: ' + data.id + ')');
        $('#taskForm input[name="action"]').val('update');
        taskModal.show();

        $.ajax({
            url: 'src/handlers/tasks_ajax.php',
            type: 'POST',
            data: { action: 'read_by_date', task_date: data.task_date },
            dataType: 'json',
            success: function(response) {
                if (response.status !== 'success' || !response.data.length) {
                    resetTaskDescriptions(data.task_description);
                    return;
                }

                $('#taskDescriptions').empty();
                response.data.forEach(function(task) {
                    $('#taskDescriptions').append(createDescriptionRow(task.task_description));
                    $('#taskDescriptions .task-id').last().val(task.id);
                });
                updateDescriptionRemoveButtons();
            },
            error: function() {
                resetTaskDescriptions(data.task_description);
                alertify.error('Unable to load the other tasks for this date.');
            }
        });
    });

    $('#taskForm').on('submit', function(e) {
        e.preventDefault();
        const action = $('#taskForm input[name="action"]').val();
        const formData = $(this).serializeArray();
        formData.push({ name: 'action', value: action });

        $.ajax({
            url: 'src/handlers/tasks_ajax.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    taskModal.hide();
                    taskTable.ajax.reload(null, false);
                    alertify.success(response.message);
                    setTimeout(fetchTasksForCalendar, 500); 
                } else {
                    alertify.error(response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error(error, xhr.responseText);
                alertify.error('An error occurred while saving the task.');
            }
        });
    });

    $('#taskTable tbody').on('click', '.delete', function() {
        const data = taskTable.row($(this).parents('tr')).data();
        const taskId = data.id;
        const taskDesc = data.task_description;

        customAlertifyConfirm(
            'Delete Task: ' + taskDesc,
            'Are you sure you want to delete this task? This action cannot be undone.',
            'danger',
            function() {
                $.ajax({
                    url: 'src/handlers/tasks_ajax.php',
                    type: 'POST',
                    data: { action: 'delete', id: taskId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            taskTable.ajax.reload(null, false);
                            alertify.success(response.message);
                            setTimeout(fetchTasksForCalendar, 500); 
                        } else {
                            alertify.error(response.message);
                        }
                    },
                    error: function() {
                        alertify.error('An error occurred during deletion.');
                    }
                });
            }
        );
    });


    // event functions
    const eventTable = $('#eventTable').DataTable({
        "processing": true,
        "serverSide": true,
        "order": [[4, 'desc']], // or 'asc'
        "ajax": {
            "url": "src/handlers/calendar_events.php",
            "type": "POST",
            "data": { action: 'read' }
        },
        "columns": [
            { "data": "id" },
            { "data": "title" },
            { "data": "description" },
            { "data": "event_type" },
            { "data": "event_date", "render": function(data) { return formatDate(data); } },
            { 
                "data": null,
                "defaultContent": `
                    <div class="btn-group">
                        <button type="button" class="btn btn-light rounded-1 btn-sm" data-bs-toggle="dropdown" aria-expanded="false">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-three-dots-vertical" viewBox="0 0 16 16">
                                <path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                            </svg>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="edit dropdown-item" href="#" data-bs-toggle='modal' data-bs-target='#eventModal'><i class="fas fa-edit"></i> Edit</a></li>
                            <li><a class="delete dropdown-item" href="#"><i class="fas fa-trash"></i> Delete</a></li>
                        </ul>
                    </div>`
            }
        ]
    });

    const eventModal = new bootstrap.Modal(document.getElementById('eventModal'));

    $('#addEventBtn').on('click', function() {
        $('#eventForm')[0].reset();
        $('#event_title').val('');
        $('#event_description').val('');
        $('#eventForm input[name="action"]').val('create');
        $('#event_date').val(dateFns.format(new Date(), 'yyyy-MM-dd'));
    });

    $('#eventTable tbody').on('click', '.edit', function() {
        const data = eventTable.row($(this).parents('tr')).data();
        $('#event_id').val(data.id);
        $('#event_date').val(data.event_date);
        $('#event_title').val(data.title);
        $('#event_type').val(data.event_type);
        $('#event_description').val(data.description);
        $('#eventModalLabel').text('Edit Event (ID: ' + data.id + ')');
        $('#eventForm input[name="action"]').val('update');
        eventModal.show();
    });

    $('#eventForm').on('submit', function(e) {
        e.preventDefault();
        const action = $('#eventForm input[name="action"]').val();
        const formData = $(this).serializeArray();
        formData.push({ name: 'action', value: action });

        $.ajax({
            url: 'src/handlers/calendar_events.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    eventModal.hide();
                    eventTable.ajax.reload(null, false);
                    alertify.success(response.message);
                    setTimeout(fetchTasksForCalendar, 500); 
                } else {
                    alertify.error(response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error(error, xhr.responseText);
                alertify.error('An error occurred while saving the event.');
            }
        });
    });

    $('#eventTable tbody').on('click', '.delete', function() {
        const data = eventTable.row($(this).parents('tr')).data();
        const eventId = data.id;
        const eventDesc = data.event_description;

        customAlertifyConfirm(
            'Delete event: ' + eventDesc,
            'Are you sure you want to delete this event? This action cannot be undone.',
            'danger',
            function() {
                $.ajax({
                    url: 'src/handlers/calendar_events.php',
                    type: 'POST',
                    data: { action: 'delete', id: eventId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            eventTable.ajax.reload(null, false);
                            alertify.success(response.message);
                            setTimeout(fetchTasksForCalendar, 500); 
                        } else {
                            alertify.error(response.message);
                        }
                    },
                    error: function() {
                        alertify.error('An error occurred during deletion.');
                    }
                });
            }
        );
    });
});

$(document).ready(function() {
    // Load existing preferences when modal opens
    $('#loadPrefsBtn').click(function() {
        $.post('src/handlers/prefs_handler.php', { action: 'get_prefs' }, function(response) {
            if(response.status === 'success' && response.data) {
                const d = response.data;
                $('[name="dep_head"]').val(d.dep_head);
                $('[name="designation"]').val(d.designation);
                $('[name="doc_owner_name"]').val(d.doc_owner_name);
                $('[name="day_salary"]').val(d.day_salary);
                $('[name="owner_desig"]').val(d.owner_desig);
                $('[name="department"]').val(d.department);
            }
        }, 'json');
    });

    // Handle Upsert (Save/Update)
    $('#prefsForm').submit(function(e) {
        e.preventDefault();
        $.post('src/handlers/prefs_handler.php', $(this).serialize(), function(response) {
            if(response.status === 'success') {
                alertify.success(response.message);
                bootstrap.Modal.getInstance($('#prefsModal')).hide();
            }
        }, 'json');
    });
});

// customAlertifyConfirm(
//     'Just asking', 
//     'Are you still okay bruh?',
//     'info', 
//     function() { // OK (Confirm) button action
//         alertify.success('Good you are okay :>');
//     }, 
//     function() { // Cancel (Cancel) button action
//         alertify.error('You are not okay :<');
//     }
// );

