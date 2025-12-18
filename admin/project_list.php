<?php
session_start();
include("../config/db.php");

// Роль текшерүү (мисалы, admin гана көрө алат)
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Бардык проекттерди алуу
$result = $conn->query("SELECT * FROM projects ORDER BY id DESC");
if(!$result){ die("SQL ката: ".$conn->error); }
?>

<!DOCTYPE html>
<html>
<head>
    <title>Бардык проекттер</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
</head>
<body class="container mt-4">
<h3>💼 Бардык проекттер</h3>

<table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Проект аты</th>
            <th>Клиент</th>
            <th>Башталыш</th>
            <th>Аяктоо</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row=$result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['client']) ?></td>
            <td><?= htmlspecialchars($row['start_date']) ?></td>
            <td><?= htmlspecialchars($row['end_date']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</body>
</html>
