<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIP менеджери</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="vip-body">
    <nav class="navbar navbar-expand-lg navbar-dark bg-vip shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">👑 VIP менеджери</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarVip">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarVip">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="vip_list.php">📋 VIP тизмеси</a></li>
                    <li class="nav-item"><a class="nav-link" href="vip_add.php">➕ Кошуу</a></li>
                    <li class="nav-item"><a class="nav-link" href="vip_archive_manager.php">📦 Архив (менеджер)</a></li>
                    <li class="nav-item"><a class="nav-link" href="vip_clients_archive.php">🗄️ Архив (клиенттер)</a></li>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="../logout.php">🚪 Чыгуу</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container py-4">
