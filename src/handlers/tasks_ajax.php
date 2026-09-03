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

if ($action === 'read_by_date') {
    $date = sanitize_input($conn, $_POST['task_date'] ?? '');
    $stmt = $conn->prepare(
        "SELECT id, task_date, task_description
         FROM task_accomplished
         WHERE user_id = ? AND task_date = ? AND is_deleted = 0
         ORDER BY id"
    );
    $stmt->bind_param("is", $user_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $data]);
    $stmt->close();
    exit;
}

// --- CREATE & UPDATE ---
if ($action === 'create' || $action === 'update') {
    $id = isset($_POST['id']) ? sanitize_input($conn,$_POST['id']) : null;
    $date = sanitize_input($conn,$_POST['task_date']);
    $descriptions = $_POST['task_descriptions'] ?? [];

    if (!is_array($descriptions)) {
        $descriptions = [$descriptions];
    }

    if (!$descriptions && isset($_POST['task_description'])) {
        $descriptions = [$_POST['task_description']];
    }

    $descriptions = array_values(array_filter(array_map(
        static function ($description) use ($conn) {
            return sanitize_input($conn, (string) $description);
        },
        $descriptions
    ), static function ($description) {
        return $description !== '';
    }));

    if (!$descriptions) {
        http_response_code(422);
        echo json_encode(["status"=>"error", "message"=>"Add at least one description."]);
        exit;
    }

    $taskIds = $_POST['task_ids'] ?? [];
    if (!is_array($taskIds)) {
        $taskIds = [$taskIds];
    }

    if ($action === 'create') {
        $stmt = $conn->prepare(
            "INSERT INTO task_accomplished (user_id, task_date, task_description) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iss", $user_id, $date, $task_description);

        $conn->begin_transaction();
        $success = true;
        foreach ($descriptions as $task_description) {
            if (!$stmt->execute()) {
                $success = false;
                break;
            }
        }

        if ($success) {
            $conn->commit();
        } else {
            $conn->rollback();
        }
        $stmt->close();
    } elseif ($taskIds) {
        $taskIds = array_values(array_filter(array_map('intval', $taskIds)));
        $originalDate = sanitize_input($conn, $_POST['original_task_date'] ?? $date);
        $conn->begin_transaction();
        $success = true;

        $deleteStmt = $conn->prepare(
            "UPDATE task_accomplished
             SET is_deleted=1, deleted_at=NOW()
             WHERE user_id=? AND task_date=? AND is_deleted=0"
        );
        $deleteStmt->bind_param("is", $user_id, $originalDate);
        $success = $deleteStmt->execute();
        $deleteStmt->close();

        if ($success) {
            $insertStmt = $conn->prepare(
                "INSERT INTO task_accomplished (user_id, task_date, task_description) VALUES (?, ?, ?)"
            );
            $insertStmt->bind_param("iss", $user_id, $date, $task_description);
            foreach ($descriptions as $task_description) {
                if (!$insertStmt->execute()) {
                    $success = false;
                    break;
                }
            }
            $insertStmt->close();
        }

        if ($success) {
            $conn->commit();
        } else {
            $conn->rollback();
        }
    } else {
        $task_description = $descriptions[0];
        $stmt = $conn->prepare(
            "UPDATE task_accomplished
             SET task_date=?, task_description=?, updated_at=NOW()
             WHERE id=? AND user_id=?"
        );
        $stmt->bind_param("ssii", $date, $task_description, $id, $user_id);
        $success = $stmt->execute();
        $stmt->close();
    }

    if ($success) {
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
