<!DOCTYPE html>
<html lang="ru">
<head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Менеджер айлыктары</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="css/style.css">
</head>
<body class="ms-body">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">💵 Айлыктар</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#msNav" aria-controls="msNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="msNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="employees_hours.php">⏱️ Рабочее время</a></li>
                <li class="nav-item"><a class="nav-link" href="salaries_list.php">Бардык айлыктар</a></li>
                <li class="nav-item"><a class="nav-link" href="add_salary.php">Айлык кошуу</a></li>
                <li class="nav-item"><a class="nav-link" href="salary_reports.php">Отчеттор</a></li>
            </ul>
            <div class="d-flex">
                <a class="btn btn-outline-light" href="../logout.php">🚪 Чыгуу</a>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
