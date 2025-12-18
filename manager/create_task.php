<?php
session_start();
include(__DIR__ . "/../config/db.php"); // $conn MySQLi объект


if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['hr','admin'])){
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $assigned_to = intval($_POST['assigned_to']);
    $due = $_POST['due_date'] ?: null;
    $assigned_by = $_SESSION['user_id'];

    $stmt = $conn->prepare("
        INSERT INTO tasks (assigned_by, assigned_to, title, description, due_date)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("iisss", $assigned_by, $assigned_to, $title, $desc, $due);
    $stmt->execute();

    header("Location: hr_dashboard.php");
    exit;
}
?>
