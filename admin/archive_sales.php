<?php
session_start();
include("../config/db.php");

// Админ текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Архивдеги сатуу жазуулары
$query = "SELECT s.id, e.fullname, s.client_name, s.product, s.amount, s.sale_date, s.status
          FROM sales s
          LEFT JOIN employees e ON s.employee_id = e.id
          WHERE s.status = 'Archived'
          ORDER BY s.sale_date DESC";

$result = $conn->query($query);

if(!$result){
    die("SQL ката: " . $conn->error);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>📦 Сатуулар Архиви</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
</head>
<body class="container mt-4">

<h3>📦 Архивдеги Сатуулар</h3>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>#</th>
            <th>Кызматкер</th>
            <th>Клиент</th>
            <th>Продукт</th>
            <th>Сумма ($)</th>
            <th>Ай</th>
            <th>Жыл</th>
            <th>Статус</th>
        </tr>
    </thead>
    <tbody>
        <?php $i=1; while($row = $result->fetch_assoc()): ?>
        <?php
            $date = date_parse($row['sale_date']);
        ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['fullname'] ?? "—") ?></td>
            <td><?= htmlspecialchars($row['client_name']) ?></td>
            <td><?= htmlspecialchars($row['product']) ?></td>
            <td>$<?= number_format($row['amount'], 2) ?></td>
            <td><?= $date['month'] ?></td>
            <td><?= $date['year'] ?></td>
            <td><span class="badge bg-secondary"><?= $row['status'] ?></span></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>
