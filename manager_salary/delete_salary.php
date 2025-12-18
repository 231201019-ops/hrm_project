<?php
session_start();
include("../config/db.php");

// Роль текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php");
    exit;
}

// ID жок болсо тизмеге кайтарабыз
if(!isset($_GET['id'])) {
    header("Location: salaries_list.php");
    exit;
}

$id = (int)$_GET['id'];
$deleted_by = $_SESSION['user_id'];

// 1. Архивге көчүрүү
$archive_sql = "
    INSERT INTO salaries_archive (employee_id, amount, month, year, status, deleted_by)
    SELECT employee_id, amount, month, year, status, ?
    FROM salaries 
    WHERE id = ?
";

$stmt = $conn->prepare($archive_sql);
$stmt->bind_param("ii", $deleted_by, $id);
$stmt->execute();
$stmt->close();

// 2. Оригиналдан өчүрүү
$delete_sql = "DELETE FROM salaries WHERE id = ?";
$stmt2 = $conn->prepare($delete_sql);
$stmt2->bind_param("i", $id);
$stmt2->execute();
$stmt2->close();

// Кайра тизмеге жөнөтүү
header("Location: salaries_list.php");
exit;
?>
