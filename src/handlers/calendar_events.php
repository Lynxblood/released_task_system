<?php
require_once 'guard.php';
requireAdmin();
require_once '../config/database.php';

$action = $_POST['action'] ?? '';


function sanitize_input($conn, $data) {
    return $conn->real_escape_string(trim($data));
}
// --- READ ---
if ($action === 'read') {
    $draw = $_POST['draw'];
    $start = $_POST['start'];
    $length = $_POST['length'];
    $search = sanitize_input($conn, $_POST['search']['value']);
    $order_column_index = $_POST['order'][0]['column'];
    $order_dir = $_POST['order'][0]['dir'];
    $columns = ['id','event_title','event_description', 'event_type', 'event_date'];
    $order_column = $columns[$order_column_index];

    $total_sql = "SELECT COUNT(*) FROM calendar_events WHERE is_active=1";
    $total_result = $conn->query($total_sql);
    $total_records = $total_result->fetch_row()[0];

    $sql = "SELECT id, title, description, event_date, is_global, event_type FROM calendar_events WHERE is_active=1";
    if (!empty($search)) {
        $sql .= " AND (description LIKE '%$search%')";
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
if ($action === 'create') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $date = $_POST['event_date'];
    $type = $_POST['event_type'];

    $stmt = $conn->prepare(
        "INSERT INTO calendar_events 
         (title, description, event_date, event_type, created_by)
         VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "ssssi",
        $title,
        $desc,
        $date,
        $type,
        $_SESSION['id']
    );

    $stmt->execute();

    echo json_encode(["status"=>"success","message"=>"Task saved successfully."]);
}
// --- CREATE & UPDATE ---
if ($action === 'update') {
    $id = $_POST['id'];
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $date = $_POST['event_date'];
    $type = $_POST['event_type'];

    if ($action === 'update') {
        $sql = "UPDATE calendar_events SET title='$title', description='$desc', event_date='$date', event_type='$type', updated_at=NOW() WHERE id=$id";
    }

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status"=>"success","message"=>"Event saved successfully."]);
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"SQL Error: ".$conn->error]);
    }
}

// --- DELETE (soft delete) ---
if ($action === 'delete') {
    $id = sanitize_input($conn,$_POST['id']);
    $sql = "UPDATE calendar_events SET is_active=0, updated_at=NOW() WHERE id=$id";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status"=>"success","message"=>"Event deleted successfully."]);
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"SQL Error: ".$conn->error]);
    }
}
