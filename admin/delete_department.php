<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");

$id = $_GET['id'];
$conn->query("DELETE FROM departments WHERE id=$id");

header("Location: departments.php");
exit;
