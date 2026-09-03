<?php
    require_once 'src/handlers/guard.php';
    require_once 'src/config/database.php';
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
<?php
$daySalary = 0.0;
$totalWorkDays = 0;
$totalWorkHours = 0;

$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT) ?: (int) date('m');
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: (int) date('Y');

$month = max(1, min(12, $month));
$year = max(2000, min(2100, $year));

$payrollPeriod = $_GET['period'] ?? 'first';
$payrollPeriod = in_array($payrollPeriod, ['first', 'second'], true)
    ? $payrollPeriod
    : 'first';

$calendarDate = new DateTime(sprintf('%04d-%02d-01', $year, $month));

if ($payrollPeriod === 'first') {
    $startDate = sprintf('%04d-%02d-01', $year, $month);
    $endDate = sprintf('%04d-%02d-15', $year, $month);
    $periodLabel = '1st - 15th';
} else {
    $startDate = sprintf('%04d-%02d-16', $year, $month);
    $endDate = $calendarDate->format('Y-m-t');
    $periodLabel = '16th - ' . $calendarDate->format('t');
}

/* Get the user's daily salary */
$stmt = $conn->prepare(
    "SELECT day_salary
     FROM user_preferences
     WHERE user_id = ?"
);
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $daySalary = (float) $row['day_salary'];
}

/* Get unique accomplished-task dates only within the selected period */
$stmt = $conn->prepare(
    "SELECT DISTINCT DATE(task_date) AS work_date
     FROM task_accomplished
     WHERE user_id = ?
       AND task_date >= ?
       AND task_date < DATE_ADD(?, INTERVAL 1 DAY)
       AND is_deleted = 0
    AND DAYOFWEEK(task_date) NOT IN (1, 7)
     ORDER BY work_date"
);
$stmt->bind_param("iss", $_SESSION['id'], $startDate, $endDate);
$stmt->execute();

$result = $stmt->get_result();
$workDays = [];

while ($row = $result->fetch_assoc()) {
    $workDays[] = $row['work_date'];
}

$totalWorkDays = count($workDays);

/*
 * Group work dates by week.
 * The whole week's hours depend on whether that week's Friday is a holiday.
 */
$weeks = [];

foreach ($workDays as $workDate) {
    $date = new DateTime($workDate);
    $monday = clone $date;
    $monday->modify('-' . ((int) $date->format('N') - 1) . ' days');

    $weekKey = $monday->format('Y-m-d');
    $fridayDate = clone $monday;
    $fridayDate->modify('+4 days');

    if (!isset($weeks[$weekKey])) {
        $weeks[$weekKey] = [
            'work_days' => 0,
            'friday' => $fridayDate->format('Y-m-d'),
        ];
    }

    $weeks[$weekKey]['work_days']++;
}

/* Calculate total working hours */
$holidayStmt = $conn->prepare(
    "SELECT COUNT(*) AS holiday_count
     FROM calendar_events
     WHERE DATE(event_date) = ?
       AND event_type = 'holiday'"
);

foreach ($weeks as $week) {
    $holidayStmt->bind_param("s", $week['friday']);
    $holidayStmt->execute();

    $holidayResult = $holidayStmt->get_result();
    $holidayRow = $holidayResult->fetch_assoc();

    $friHoliday = ((int) ($holidayRow['holiday_count'] ?? 0)) > 0;

    // Friday holiday: 8 hours; otherwise: 10 hours
    $workingHoursPerDay = $friHoliday ? 8 : 10;

    $totalWorkHours += $week['work_days'] * $workingHoursPerDay;
}

/* Salary is based only on tasks in the selected payroll period */
$estimatedSalary = ($daySalary / 8) * $totalWorkHours;
?>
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
                        <!-- OPTION TO EXPORTING STRICTLY DO NOT MADE CHANGES HERE -->
                        <?php $currentMonth = sprintf('%02d', $month); ?>

                        <select id="navMonth" class="form-select mb-2">
                            <option value="01" <?= $currentMonth == '01' ? 'selected' : '' ?>>January</option>
                            <option value="02" <?= $currentMonth == '02' ? 'selected' : '' ?>>February</option>
                            <option value="03" <?= $currentMonth == '03' ? 'selected' : '' ?>>March</option>
                            <option value="04" <?= $currentMonth == '04' ? 'selected' : '' ?>>April</option>
                            <option value="05" <?= $currentMonth == '05' ? 'selected' : '' ?>>May</option>
                            <option value="06" <?= $currentMonth == '06' ? 'selected' : '' ?>>June</option>
                            <option value="07" <?= $currentMonth == '07' ? 'selected' : '' ?>>July</option>
                            <option value="08" <?= $currentMonth == '08' ? 'selected' : '' ?>>August</option>
                            <option value="09" <?= $currentMonth == '09' ? 'selected' : '' ?>>September</option>
                            <option value="10" <?= $currentMonth == '10' ? 'selected' : '' ?>>October</option>
                            <option value="11" <?= $currentMonth == '11' ? 'selected' : '' ?>>November</option>
                            <option value="12" <?= $currentMonth == '12' ? 'selected' : '' ?>>December</option>
                        </select>

                        <select id="navYear" class="form-select mb-2">
                            <?php for ($y = date('Y') - 5; $y <= date('Y') + 5; $y++): ?>
                                <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>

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
    <div class="row mb-4 g-3">

    <div class="col-md-8">
        <div class="card shadow-sm payroll-card h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h6 class="text-muted mb-1">Estimated Salary</h6>
                        <h2 class="mb-1 text-success fw-bold">
                            ₱<?= number_format($estimatedSalary, 2) ?>
                        </h2>
                        <small class="text-muted">
                            <?= htmlspecialchars($periodLabel) ?>,
                            <?= $calendarDate->format('F Y') ?>
                        </small>
                    </div>

                    <div class="text-success" style="font-size: 2.8rem; opacity: 0.25;">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                    
                <div>
                    <hr>

                    <div class="row text-center">
                        <div class="col-4">
                            <small class="text-muted d-block">Day Salary</small>
                            <strong>₱<?= number_format($daySalary, 2) ?></strong>
                        </div>

                        <div class="col-4">
                            <small class="text-muted d-block">Work Days</small>
                            <strong><?= $totalWorkDays ?></strong>
                        </div>

                        <div class="col-4">
                            <small class="text-muted d-block">Work Hours</small>
                            <strong><?= $totalWorkHours ?> hrs</strong>
                        </div>
                    </div>

                    <small class="text-muted d-block mt-3">
                        <i class="fas fa-info-circle me-1"></i>
                        Salary is based on accomplished tasks.
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm payroll-card h-100">
            <div class="card-body">
                <h6 class="text-muted mb-3">Payroll Period</h6>

                <form method="get" class="row g-2 mb-3" id="payrollFilterForm">
                    <div class="col-6">
                        <label for="payrollMonth" class="form-label small">Month</label>
                        <select name="month" id="payrollMonth" class="form-select">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-6">
                        <label for="payrollYear" class="form-label small">Year</label>
                        <select name="year" id="payrollYear" class="form-select">
                            <?php for ($y = date('Y') - 5; $y <= date('Y') + 5; $y++): ?>
                                <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <input type="hidden" name="period" value="<?= htmlspecialchars($payrollPeriod) ?>">

                    <div class="col-12">
                        <button type="button" class="btn btn-primary w-100" onclick="applyPayrollFilter()">
                            Apply Filter
                        </button>
                    </div>
                </form>

                <div class="d-grid gap-2">
                    <a href="?month=<?= $month ?>&year=<?= $year ?>&period=first"
                       class="btn btn-<?= $payrollPeriod === 'first' ? 'primary' : 'outline-primary' ?>">
                        1st - 15th
                    </a>

                    <a href="?month=<?= $month ?>&year=<?= $year ?>&period=second"
                       class="btn btn-<?= $payrollPeriod === 'second' ? 'primary' : 'outline-primary' ?>">
                        16th - <?= date('t', strtotime("$year-$month-01")) ?>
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
                        <label class="form-label">Your salary (per day)</label>
                        <input type="number" name="day_salary" class="form-control" required>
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
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Descriptions</label>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="addDescriptionBtn">
                                <i class="fas fa-plus me-1"></i> Add description
                            </button>
                        </div>
                        <div id="taskDescriptions">
                            <div class="input-group mb-2 task-description-row">
                                <textarea name="task_descriptions[]" class="form-control task-description" rows="2" required></textarea>
                                <button type="button" class="btn btn-outline-danger remove-description" aria-label="Remove description" title="Remove description">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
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
    const selectedMonth = Number(<?= (int) $month ?>);
    const selectedYear = Number(<?= (int) $year ?>);
    currentCalendarDate = new Date(selectedYear, selectedMonth - 1, 1);

    function syncPayrollControls(date) {
        const month = Number(format(date, 'M'));
        const year = Number(format(date, 'yyyy'));

        const payrollMonth = document.getElementById('payrollMonth');
        const payrollYear = document.getElementById('payrollYear');
        const navMonth = document.getElementById('navMonth');
        const navYear = document.getElementById('navYear');

        if (payrollMonth) payrollMonth.value = String(month).padStart(2, '0');
        if (payrollYear) payrollYear.value = String(year);
        if (navMonth) navMonth.value = String(month).padStart(2, '0');
        if (navYear) navYear.value = String(year);
    }

    function applyPayrollFilter() {
        const month = document.getElementById('payrollMonth').value;
        const year = document.getElementById('payrollYear').value;
        const period = document.querySelector('input[name="period"]').value;

        window.location.href =
            `index.php?month=${encodeURIComponent(month)}&year=${encodeURIComponent(year)}&period=${encodeURIComponent(period)}`;
    }

    function generateReport() {
        const month = document.getElementById('navMonth').value;
        const year = document.getElementById('navYear').value;

        window.location.href =
            `src/handlers/generate_report.php?month=${encodeURIComponent(month)}&year=${encodeURIComponent(year)}`;
    }
</script>

</body>
</html>
