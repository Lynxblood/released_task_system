<?php
session_start();
require_once '../../vendor/autoload.php'; // Path to composer's autoloader
require_once '../config/database.php';

use PhpOffice\PhpWord\TemplateProcessor;

if (!isset($_SESSION['loggedin'])) exit;

$user_id = $_SESSION['id'];
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// 1. Fetch User Preferences (The "Who")
$pref_query = "SELECT * FROM user_preferences WHERE user_id = $user_id LIMIT 1";
$pref_result = $conn->query($pref_query);
$prefs = $pref_result->fetch_assoc();

// 2. Fetch Tasks for the specific month (The "What")
$task_query = "SELECT task_date, task_description FROM task_accomplished 
               WHERE user_id = $user_id 
               AND MONTH(task_date) = '$month' 
               AND YEAR(task_date) = '$year' 
               AND is_deleted = 0 
               ORDER BY task_date ASC";
$task_result = $conn->query($task_query);
// 2. Group Tasks by Date
$tasks_by_date = [];
while ($row = $task_result->fetch_assoc()) {
    $date_key = date('d', strtotime($row['task_date']));
    // Assuming task_description might contain multiple lines/bullets, 
    // or you just want each database entry as its own row.
    $tasks_by_date[] = [
        't_date' => $date_key,
        't_desc' => $row['task_description']
    ];
}

// 3. Initialize Template Processor
$templatePath = '../templates/monthly_report_template.docx';
if (!file_exists($templatePath)) {
    die("Template file not found!");
}
$templateProcessor = new TemplateProcessor($templatePath);

// 4. Replace Header/Footer Values
$templateProcessor->setValue('dep_head', $prefs['dep_head'] ?? 'N/A');
$templateProcessor->setValue('designation', $prefs['designation'] ?? 'N/A');
$templateProcessor->setValue('doc_owner_name', $prefs['doc_owner_name'] ?? 'N/A');
$templateProcessor->setValue('owner_desig', $prefs['owner_desig'] ?? 'N/A');
$templateProcessor->setValue('department', $prefs['department'] ?? 'N/A');
$templateProcessor->setValue('report_month', date('F Y', strtotime("$year-$month-01")));

// 5. Clone Rows based on the Task List
// Use cloneRow for tables. 't_date' is the placeholder inside your table row.
$templateProcessor->cloneRow('t_date', count($tasks_by_date));

foreach ($tasks_by_date as $index => $task) {
    $rowNumber = $index + 1;
    $templateProcessor->setValue("t_date#$rowNumber", $task['t_date']);
    $templateProcessor->setValue("t_desc#$rowNumber", $task['t_desc']);
}

// 6. Output the file
$fileName = "Accomplishment_Report_" . date('M_Y') . ".docx";
header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");
header("Content-Disposition: attachment; filename=\"$fileName\"");

$templateProcessor->saveAs('php://output');
exit;