<?php
session_start();
include("../config/db.php");
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); exit;
}

if(isset($_GET['id'])){
    $id = (int)$_GET['id'];
    $deleted_by = $_SESSION['user_id'] ?? 0;

    // Архивге көчүрүү
    $stmt = $conn->prepare("
        INSERT INTO sales_archive 
            (employee_id, client, amount, sale_date, status, deleted_by)
        SELECT employee_id, client, amount, sale_date, status, ?
        FROM sales WHERE id=?
    ");
    $stmt->bind_param("ii",$deleted_by,$id);
    $stmt->execute();
    $stmt->close();

    // Оригиналды өчүрүү
    $conn->query("DELETE FROM sales WHERE id=$id");
}

header("Location: sales_list.php");
exit;
?>
