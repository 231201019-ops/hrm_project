<?php
session_start();
include("../config/db.php");

// Админ гана көрөт
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

$query = "SELECT * FROM vip_clients_archive ORDER BY deleted_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>📦 VIP Архив</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
</head>
<body class="container mt-4">

<h3>📦 VIP Архив</h3>

<table class="table table-bordered table-striped table-hover">
    <thead>
        <tr>
            <th>#</th>
            <th>Аты</th>
            <th>Компания</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Өчүрүлгөн убактысы</th>
            <th>Өчүргөн</th>
        </tr>
    </thead>
    <tbody>
        <?php $i=1; while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['company']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['deleted_at'] ?></td>
            <td><?= $row['deleted_by'] ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>
