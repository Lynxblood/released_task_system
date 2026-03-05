<?php
    require_once 'src/handlers/guard.php';
    requireLogin();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebCreax | Welcome <?php echo htmlspecialchars($_SESSION['name']); ?></title>
	<link rel="icon"  href="src/img/logo/webcreax_logo.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.css">
    <!-- Alertify CSS -->
    <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/css/alertify.min.css"/>
    <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/css/themes/bootstrap.min.css"/>
    <style>
        body { background-color: #f4f7f6; }
        .container { margin-top: 30px; }
        .dataTables_wrapper .dataTables_filter input { border-radius: 5px; border: 1px solid #ccc; padding: 5px; }
    </style>
</head>
<style>
    /* Calendar Styles */
.calendar-card {
    min-height: 400px;
}
.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 5px;
}
.calendar-day-name {
    text-align: center;
    font-weight: bold;
    color: #6c757d;
    font-size: 0.9rem;
    padding: 5px 0;
}
.calendar-day {
    background-color: #fff;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    height: 80px;
    padding: 5px;
    position: relative;
    cursor: pointer;
    transition: background 0.2s;
}
.calendar-day:hover {
    background-color: #f8f9fa;
    border-color: #dee2e6;
}
.calendar-day.empty {
    background-color: #f4f7f6; /* Dim days from prev/next month */
    color: #adb5bd;
}
.calendar-day.today {
    border: 2px solid #0d6efd;
}
/* .task-marker {
    display: block;
    width: 8px;
    height: 8px;
    background-color: #dc3545;
    border-radius: 50%;
    margin: 2px auto;
} */

.allEventParent{
    position: absolute;
    bottom: 5px;
    right: 5px;
}
.calendar-day .badge {
    font-size: 0.65rem;
}

.task-count {
    font-size: 0.7rem;
    background: #0d6efd;
    color: white;
    padding: 1px 4px;
    border-radius: 4px;
}
</style>
<body>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center bg-white p-3 mb-4 shadow-sm rounded">
        <!-- <h3 class="mb-0 text-dark"><span class="text-primary">Task</span> Dashboard</h3> -->
        <img src="src/img/logo/webcreax_emblem.png" alt="emblem" class="rounded-1" style="width: 150px;" />
        <div class="d-flex justify-content-center align-items-center">
            <span class="me-3 text-secondary">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight" aria-controls="offcanvasRight">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-list" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                </svg>
            </button>

            <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasRight" aria-labelledby="offcanvasRightLabel">
                <div class="offcanvas-header border-bottom">
                    <h5 class="offcanvas-title" id="offcanvasRightLabel">Navigation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>

                <!-- SIDEBAR BODY -->
                <div class="offcanvas-body d-flex flex-column h-100 p-3">

                    <!-- TOP NAVIGATION -->
                    <div class="d-flex flex-column gap-2">

                        <button class="btn btn-outline-primary btn-sm text-start"
                                data-bs-toggle="modal"
                                data-bs-target="#prefsModal"
                                id="loadPrefsBtn">
                            <i class="fas fa-cog me-2"></i> Preferences
                        </button>

                        <select id="month" class="form-select mb-2">
                            <option value="01">January</option>
                            <option value="02">February</option>
                            <option value="03">March</option>
                            <option value="04">April</option>
                            <option value="05">May</option>
                            <option value="06">June</option>
                            <option value="07">July</option>
                            <option value="08">August</option>
                            <option value="09">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>

                        <select id="year" class="form-select mb-2"></select>

                        <button class="btn btn-success btn-sm w-100" onclick="generateReport()">
                            <i class="fas fa-file-word me-2"></i> Generate Report
                        </button>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                            <hr>
                            <small class="text-muted">Admin Panel</small>

                            <button id="addEventBtn" class="btn btn-outline-warning btn-sm text-start mt-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#eventModal">
                                <i class="fas fa-calendar-plus me-2"></i> Add Calendar Event
                            </button>
                        <?php endif; ?>



                    </div>

                    <!-- PUSHES LOGOUT TO BOTTOM -->
                    <div class="mt-auto pt-3 border-top">
                        <a href="src/handlers/auth.php?logout=true"
                        class="btn btn-outline-danger btn-sm w-100">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
    <!-- Tasks Calendar -->
     <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm calendar-card">
                <div class="card-body">
                    <div class="calendar-header">
                        <button class="btn btn-sm btn-outline-primary" id="prevMonthBtn">&lt;</button>
                        <h4 class="m-0" id="currentMonthLabel">Month Year</h4>
                        <button class="btn btn-sm btn-outline-primary" id="nextMonthBtn">&gt;</button>
                    </div>
                    
                    <div class="calendar-grid mb-2">
                        <div class="calendar-day-name">Sun</div>
                        <div class="calendar-day-name">Mon</div>
                        <div class="calendar-day-name">Tue</div>
                        <div class="calendar-day-name">Wed</div>
                        <div class="calendar-day-name">Thu</div>
                        <div class="calendar-day-name">Fri</div>
                        <div class="calendar-day-name">Sat</div>
                    </div>

                    <div class="calendar-grid" id="calendarGrid">
                        </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Calendar Events Modal -->
        <div class="modal fade" id="eventModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="eventForm">
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title">Add Calendar Event</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="id" id="event_id">
                            <input type="hidden" name="action" value="create">

                            <input id="event_title" class="form-control mb-2" name="title" placeholder="Title" required>
                            <textarea id="event_description" class="form-control mb-2" name="description"></textarea>

                            <input id="event_date" type="date" class="form-control mb-2" name="event_date" required>

                            <select class="form-select" name="event_type" id="event_type" >
                                <option value="holiday">Holiday</option>
                                <option value="academic">Academic Event</option>
                            </select>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-warning w-100">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <!-- Tasks Card -->
    <div class="card shadow-lg mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Tasks</h5>
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#taskModal" id="addTaskBtn">
                <i class="fas fa-plus-circle me-1"></i> Add Task
            </button>
        </div>
        <div class="card-body overflow-x-auto">
            <table id="taskTable" class="table table-striped table-hover" style="width:100%">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Description</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <!-- Admin holiday table -->
    <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <div class="card shadow-lg mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Events</h5>
                <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#eventModal" id="addEventBtn">
                    <i class="fas fa-plus-circle me-1"></i> Add Event
                </button>
            </div>
            <div class="card-body overflow-x-auto">
                <table id="eventTable" class="table table-striped table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Event description</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Preferences Modal -->
 <div class="modal fade" id="prefsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="prefsForm">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">User Preferences</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save_prefs">
                    <div class="mb-2">
                        <label class="form-label">Department Head</label>
                        <input type="text" name="dep_head" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Designation</label>
                        <input type="text" name="designation" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Document Owner Name</label>
                        <input type="text" name="doc_owner_name" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Owner Designation</label>
                        <input type="text" name="owner_desig" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Department</label>
                        <input type="text" name="department" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success w-100">Save Preferences</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Task Modal -->
<div class="modal fade" id="taskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="taskModalLabel">Add Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-start">
                <form id="taskForm">
                    <input type="hidden" name="id" id="task_id">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label for="task_date" class="form-label">Task Date</label>
                        <input type="date" name="task_date" id="task_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="task_description" class="form-label">Description</label>
                        <textarea name="task_description" id="task_description" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" form="taskForm" class="btn btn-primary" id="saveTaskBtn">Save Task</button>
            </div>
        </div>
    </div>
</div>

<!-- JS Libraries -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.js"></script>
<script src="//cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/alertify.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/date-fns@4.1.0/cdn.min.js"></script>
<script src="public/assets/js/crud.js"></script>
<script>
    const yearSelect = document.getElementById('year');
    const currentYear = new Date().getFullYear();

    // past, present, future
    for (let y = currentYear - 2; y <= currentYear; y++) {
        const option = document.createElement('option');
        option.value = y;
        option.textContent = y;

        if (y === currentYear) {
            option.selected = true; // default to current year
        }

        yearSelect.appendChild(option);
    }

    function generateReport() {
        const month = document.getElementById('month').value;
        const year = document.getElementById('year').value;

        window.location.href =
            `src/handlers/generate_report.php?month=${month}&year=${year}`;
    }
</script>

</body>
</html>
