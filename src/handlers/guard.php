<?php
session_start();

function requireLogin() {
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        header("Location: /login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();

    if ($_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied');
    }
}
