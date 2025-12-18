<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include("../config/db.php");

if(!isset($_GET['id'])) die("ID табылган жок!");
$id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM departments WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$stmt->close();

header("Location: view_departments.php");
exit;
