<?php
session_start();
include("../config/db.php");

// VIP менеджер гана кире алат
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'vip_manager') {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $deleted_by = $_SESSION['user_id'];
    $deleted_at = date('Y-m-d H:i:s');

    // 1️⃣ Архивге көчүрүү
    $stmt = $conn->prepare("INSERT INTO vip_clients_archive
        (id, name, company, phone, email, address, notes, deleted_at, deleted_by)
        SELECT id, name, company, phone, email, address, notes, ?, ?
        FROM vip_clients WHERE id=?");

    if(!$stmt){
        die("SQL Prepare ката: " . $conn->error);
    }

    $stmt->bind_param("sii", $deleted_at, $deleted_by, $id);
    $stmt->execute();
    $stmt->close();

    // 2️⃣ Оригиналдан өчүрүү
    $del_res = $conn->query("DELETE FROM vip_clients WHERE id=$id");
    if(!$del_res){
        die("Delete ката: " . $conn->error);
    }
}

// VIP листке кайра багыттоо
header("Location: vip_list.php");
exit;
?>
