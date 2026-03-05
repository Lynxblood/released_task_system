<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(["error" => "Access denied."]);
    exit;
}

require_once '../config/database.php';

function sanitize_input($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$user_id = $_SESSION['id'];

// --- READ ---
if ($action === 'read') {
    $draw = $_POST['draw'];
    $start = $_POST['start'];
    $length = $_POST['length'];
    $search = sanitize_input($conn, $_POST['search']['value']);
    $order_column_index = $_POST['order'][0]['column'];
    $order_dir = $_POST['order'][0]['dir'];
    $columns = ['id','task_description','task_date'];
    $order_column = $columns[$order_column_index];

    $total_sql = "SELECT COUNT(*) FROM task_accomplished WHERE user_id=$user_id AND is_deleted=0";
    $total_result = $conn->query($total_sql);
    $total_records = $total_result->fetch_row()[0];

    $sql = "SELECT id, task_date, task_description FROM task_accomplished WHERE user_id=$user_id AND is_deleted=0";
    if (!empty($search)) {
        $sql .= " AND (task_description LIKE '%$search%')";
    }

    $filtered_result = $conn->query($sql);
    $total_filtered = $filtered_result->num_rows;

    $sql .= " ORDER BY $order_column $order_dir LIMIT $start, $length";
    $result = $conn->query($sql);

    $data = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }

    echo json_encode([
        "draw" => intval($draw),
        "recordsTotal" => intval($total_records),
        "recordsFiltered" => intval($total_filtered),
        "data" => $data
    ]);
}

// --- CREATE & UPDATE ---
if ($action === 'create' || $action === 'update') {
    $id = isset($_POST['id']) ? sanitize_input($conn,$_POST['id']) : null;
    $date = sanitize_input($conn,$_POST['task_date']);
    $task_description = sanitize_input($conn,$_POST['task_description']);

    if ($action === 'create') {
        $sql = "INSERT INTO task_accomplished (user_id, task_date, task_description) VALUES ($user_id,'$date','$task_description')";
    } else {
        $sql = "UPDATE task_accomplished SET task_date='$date', task_description='$task_description', updated_at=NOW() WHERE id=$id AND user_id=$user_id";
    }

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status"=>"success","message"=>"Task saved successfully."]);
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"SQL Error: ".$conn->error]);
    }
}

// --- DELETE (soft delete) ---
if ($action === 'delete') {
    $id = sanitize_input($conn,$_POST['id']);
    $sql = "UPDATE task_accomplished SET is_deleted=1, deleted_at=NOW() WHERE id=$id AND user_id=$user_id";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status"=>"success","message"=>"Task deleted successfully."]);
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"SQL Error: ".$conn->error]);
    }
}

// ---------------------------------------------------------
// NEW: CALENDAR DATA FETCH
// ---------------------------------------------------------
// ---------------------------------------------------------
// CALENDAR DATA FETCH (TASKS + EVENTS)
// ---------------------------------------------------------
if ($action === 'read_all') {

    $data = [];

    // -------------------------
    // USER TASKS
    // -------------------------
    $taskSql = "SELECT 
                    task_date AS date,
                    task_description AS title,
                    'task' AS type
                FROM task_accomplished
                WHERE user_id = ? AND is_deleted = 0";

    $stmt = $conn->prepare($taskSql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    // -------------------------
    // GLOBAL CALENDAR EVENTS
    // -------------------------
    $eventSql = "SELECT
                    event_date AS date,
                    title,
                    event_type AS type,
                    description
                 FROM calendar_events
                 WHERE is_active = 1";

    $eventResult = $conn->query($eventSql);

    while ($row = $eventResult->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode($data);
    exit;
}


$conn->close();
?>
