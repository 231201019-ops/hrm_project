<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include("../config/db.php");

$id = intval($_GET['id'] ?? 0);
if($id > 0){
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ? LIMIT 1");
    if($stmt){
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: employees.php");
exit;
