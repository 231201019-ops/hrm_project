<?php
session_start();
include("../config/db.php");

// Админ роль текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Архивдеги сатуу жазуулары
$query = "SELECT s.id, s.client, s.amount, s.sale_date, e.full_name AS manager_name, s.deleted_at, s.deleted_by
          FROM sales_archive s
          LEFT JOIN employees e ON s.employee_id = e.user_id
          ORDER BY s.deleted_at DESC";

$result = $conn->query($query);
if(!$result){
    die("SQL ката: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>📦 Сатуулар архиви</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <style>
        body { padding-top:20px; background:#f8f9fa; }
        h3 { margin-bottom: 20px; }
        .table thead { background-color: #343a40; color: #fff; }
        .table tbody tr:hover { background-color: #e9ecef; }
        .table-responsive { overflow-x:auto; }
        td, th { vertical-align: middle; text-align: center; }
        td.amount { font-weight: bold; color: #007bff; }
    </style>
</head>
<body class="container">

<h3>📦 Сатуулар архиви</h3>

<div class="table-responsive">
<table class="table table-bordered table-striped table-hover">
    <thead>
        <tr>
            <th>#</th>
            <th>Клиент</th>
            <th>Сумма ($)</th>
            <th>Ай</th>
            <th>Жыл</th>
            <th>Менеджер</th>
            <th>Өчүрүлгөн убактысы</th>
            <th>Өчүргөн</th>
        </tr>
    </thead>
    <tbody>
        <?php $i=1; while($row = $result->fetch_assoc()): 
            $date = date_parse($row['sale_date']);
            $month = $date['month'];
            $year = $date['year'];
        ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['client']) ?></td>
            <td class="amount">$<?= number_format($row['amount'],2) ?></td>
            <td><?= $month ?></td>
            <td><?= $year ?></td>
            <td><?= htmlspecialchars($row['manager_name'] ?? '-') ?></td>
            <td><?= $row['deleted_at'] ?></td>
            <td><?= $row['deleted_by'] ?? '-' ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</div>

<a href="dashboard.php">🏠 Dashboardке кайтуу</a>

</body>
</html>
