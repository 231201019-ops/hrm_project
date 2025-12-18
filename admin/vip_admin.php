<?php
session_start();
include("../config/db.php");

// Админ гана көрөт
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// VIP колдонуучуларды алуу
$query = "SELECT id, name, company, phone, email FROM vip_clients ORDER BY id DESC";
$result = $conn->query($query);

if(!$result){
    die("SQL ката: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>📋 VIP Клиенттер</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <style>
        body { padding-top: 20px; background: #f8f9fa; }
        h3 { margin-bottom: 20px; }
        .table thead { background-color: #343a40; color: #fff; }
        .table tbody tr:hover { background-color: #e9ecef; }
        .table-responsive { overflow-x:auto; }
        td, th { vertical-align: middle; text-align: center; }
    </style>
</head>
<body class="container">

<h3>📋 VIP Клиенттер</h3>

<div class="table-responsive">
<table class="table table-bordered table-striped table-hover">
    <thead>
        <tr>
            <th>#</th>
            <th>Аты</th>
            <th>Компания</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Action</th>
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
            <td>
                <a href="edit_vip.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                <a href="delete_vip.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Чын эле өчүргүңүз келеби?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</div>

</body>
</html>
