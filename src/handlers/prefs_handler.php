<?php
session_start();
if (!isset($_SESSION['loggedin'])) exit;

require_once '../config/database.php';

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['id'];

if ($action === 'get_prefs') {
    $stmt = $conn->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    echo json_encode(["status" => "success", "data" => $result->fetch_assoc()]);
}

if ($action === 'save_prefs') {
    $dep_head = $_POST['dep_head'];
    $designation = $_POST['designation'];
    $doc_owner = $_POST['doc_owner_name'];
    $day_salary = $_POST['day_salary'];
    $owner_desig = $_POST['owner_desig'];
    $department = $_POST['department'];

    // Check if entry exists
    $check = $conn->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;

    if ($exists) {
        // UPDATE
        $sql = "UPDATE user_preferences SET 
                dep_head=?, designation=?, doc_owner_name=?, day_salary=?, owner_desig=?, department=?, updated_at=NOW() 
                WHERE user_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssissi", $dep_head, $designation, $doc_owner, $day_salary, $owner_desig, $department, $user_id);
    } else {
        // INSERT
        $sql = "INSERT INTO user_preferences (user_id, dep_head, designation, doc_owner_name, day_salary, owner_desig, department) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssiss", $user_id, $dep_head, $designation, $doc_owner, $day_salary, $owner_desig, $department);
    }

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Preferences updated!"]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
}
$conn->close();