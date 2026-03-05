<?php
session_start();
require_once '../../vendor/autoload.php';
require_once '../config/database.php';

use PhpOffice\PhpWord\TemplateProcessor;

if (!isset($_SESSION['loggedin'])) exit;

$user_id = $_SESSION['id'];
$month   = $_GET['month'] ?? date('m');
$year    = $_GET['year'] ?? date('Y');

/* -------------------------------------------------
 * 1. Fetch User Preferences
 * ------------------------------------------------- */
$pref_query  = "SELECT * FROM user_preferences WHERE user_id = $user_id LIMIT 1";
$pref_result = $conn->query($pref_query);
$prefs       = $pref_result->fetch_assoc();

/* -------------------------------------------------
 * 2. Fetch Tasks
 * ------------------------------------------------- */
$task_query = "
    SELECT task_date, task_description
    FROM task_accomplished
    WHERE user_id = $user_id
      AND MONTH(task_date) = '$month'
      AND YEAR(task_date) = '$year'
      AND is_deleted = 0
    ORDER BY task_date ASC
";
$task_result = $conn->query($task_query);

/* -------------------------------------------------
 * 3. Template Processor
 * ------------------------------------------------- */
$templatePath = '../templates/monthly_report_template.docx';
if (!file_exists($templatePath)) {
    die('Template file not found!');
}
$templateProcessor = new TemplateProcessor($templatePath);

/* -------------------------------------------------
 * 4. Static Values
 * ------------------------------------------------- */
$templateProcessor->setValue('dep_head', $prefs['dep_head'] ?? 'N/A');
$templateProcessor->setValue('designation', $prefs['designation'] ?? 'N/A');
$templateProcessor->setValue('doc_owner_name', $prefs['doc_owner_name'] ?? 'N/A');
$templateProcessor->setValue('owner_desig', $prefs['owner_desig'] ?? 'N/A');
$templateProcessor->setValue('department', $prefs['department'] ?? 'N/A');
$templateProcessor->setValue(
    'report_month',
    date('F Y', strtotime("$year-$month-01"))
);

/* -------------------------------------------------
 * 5. GROUP TASKS BY DATE
 * ------------------------------------------------- */
$groupedTasks = [];

while ($row = $task_result->fetch_assoc()) {
    $day = date('d', strtotime($row['task_date']));
    $groupedTasks[$day][] = $row['task_description'];
}

/* -------------------------------------------------
 * 6. CLONE TABLE ROWS (PER DATE)
 * ------------------------------------------------- */
$templateProcessor->cloneRow('t_date', count($groupedTasks));

/* -------------------------------------------------
 * 7. CLONE SECTION BLOCKS INSIDE EACH ROW
 * ------------------------------------------------- */
$rowIndex = 1;

foreach ($groupedTasks as $day => $tasks) {

    // Set date
    $templateProcessor->setValue("t_date#$rowIndex", $day);

    // Clone SectionBlock INSIDE THIS ROW
    $templateProcessor->cloneBlock(
        "SectionBlock#$rowIndex",
        count($tasks),
        true,
        true
    );

    // Fill bullets
    for ($taskIndex = 1; $taskIndex <= count($tasks); $taskIndex++) {
        $templateProcessor->setValue(
            "t_desc#{$rowIndex}#{$taskIndex}",
            $tasks[$taskIndex - 1]
        );
    }

    $rowIndex++;
}

/* -------------------------------------------------
 * 8. OUTPUT
 * ------------------------------------------------- */
$fileName = $prefs['doc_owner_name'] . "_" . "Accomplishment_Report_" . date('M_Y') . ".docx";
header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");
header("Content-Disposition: attachment; filename=\"$fileName\"");

$templateProcessor->saveAs('php://output');
$conn->close();
