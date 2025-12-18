<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php"); 
    exit;
}

if(!isset($_GET['id'])) {
    header("Location: salaries_list.php");
    exit;
}

$id = (int)$_GET['id'];

// 1. Архивге көчүрүү
$stmt = $conn->prepare("INSERT INTO salaries_archive (employee_id, amount, month, year, status, deleted_by)
                        SELECT employee_id, amount, month, year, 'archived', ? 
                        FROM salaries 
                        WHERE id=?");
$stmt->bind_param("ii", $_SESSION['user_id'], $id);
$stmt->execute();
$stmt->close();

// 2. Оригиналдан өчүрүү
$stmt2 = $conn->prepare("DELETE FROM salaries WHERE id=?");
$stmt2->bind_param("i", $id);
$stmt2->execute();
$stmt2->close();

// Redirect
header("Location: salaries_list.php");
exit;
?>
