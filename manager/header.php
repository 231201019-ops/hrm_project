<?php
if(!isset($_SESSION)) session_start();
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','admin'])){
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Менеджер - HRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="manager-body">

<nav class="navbar navbar-expand-lg navbar-dark manager-navbar">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            👨‍💼 Manager Portal
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Панель управления</a></li>
                <li class="nav-item"><a class="nav-link" href="employees_hours.php">⏱️ Рабочее время</a></li>
                <li class="nav-item"><a class="nav-link" href="employees.php">👥 Сотрудники</a></li>
                <li class="nav-item"><a class="nav-link" href="resumes_list.php">📄 Резюме</a></li>
                <li class="nav-item"><a class="nav-link" href="tasks_list.php">🗂️ Задачи</a></li>
                <li class="nav-item"><a class="nav-link" href="tasks_create.php">📝 Создать задачу</a></li>
                <li class="nav-item"><a class="nav-link" href="chat_ui.php">💬 Чат</a></li>
                <li class="nav-item"><a class="nav-link" href="../logout.php">🚪 Выход</a></li>
            </ul>
        </div>
    </div>
</nav>
