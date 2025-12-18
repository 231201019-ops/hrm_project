<?php
if(!isset($_SESSION)) session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'employee'){
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Сотрудник - HRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="employee-body">

<nav class="navbar navbar-expand-lg navbar-dark employee-navbar">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            👤 Employee Hub
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Панель управления</a></li>
                <li class="nav-item"><a class="nav-link" href="profile.php">👤 Мой профиль</a></li>
                <li class="nav-item"><a class="nav-link" href="tasks.php">✅ Задачи</a></li>
                <li class="nav-item"><a class="nav-link" href="my_sales.php">💰 Мои продажи</a></li>
                <li class="nav-item"><a class="nav-link" href="my_contracts.php">📄 Мои контракты</a></li>
                <li class="nav-item"><a class="nav-link" href="resume_upload.php">📋 Резюме</a></li>
                <li class="nav-item"><a class="nav-link" href="chat.php">💬 Чат</a></li>
                <li class="nav-item"><a class="nav-link" href="logo.php">🚪 Выход</a></li>
            </ul>
        </div>
    </div>
</nav>
