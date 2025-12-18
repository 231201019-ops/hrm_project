<?php
session_start();
include("../config/db.php");

// Админ гана көрө алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Архивдеги айлыктарды алуу
$query = "SELECT s.id, e.full_name AS employee_name, s.amount, s.month, s.year, s.status, s.deleted_at, s.deleted_by
          FROM salaries_archive s
          LEFT JOIN employees e ON s.employee_id = e.user_id
          ORDER BY s.deleted_at DESC";

$result = $conn->query($query);
if(!$result){
    die("SQL ката: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>📦 Айлык архиви</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<style>
body { padding-top:20px; background:#f8f9fa; }
h3 { margin-bottom: 20px; }
.table thead { background-color: #343a40; color: #fff; }
.table tbody tr:hover { background-color: #e9ecef; }
.table-responsive { overflow-x:auto; }
td, th { vertical-align: middle; text-align: center; }
.amount { font-weight: bold; color: #007bff; }
</style>
</head>
<body class="container">

<h3>📦 Айлык архиви</h3>

<div class="table-responsive">
<table class="table table-bordered table-striped table-hover">
<thead>
<tr>
    <th>#</th>
    <th>Кызматкер</th>
    <th>Сумма ($)</th>
    <th>Ай</th>
    <th>Жыл</th>
    <th>Статус</th>
    <th>Өчүрүлгөн убактысы</th>
    <th>Өчүргөн</th>
</tr>
</thead>
<tbody>
<?php $i=1; while($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($row['employee_name'] ?? '-') ?></td>
    <td class="amount"><?= number_format($row['amount'],2) ?> $</td>
    <td><?= htmlspecialchars($row['month']) ?></td>
    <td><?= htmlspecialchars($row['year']) ?></td>
    <td><?= ucfirst($row['status']) ?></td>
    <td><?= $row['deleted_at'] ?></td>
    <td><?= $row['deleted_by'] ?? '-' ?></td>
</tr>
<?php endwhile; ?>
<?php if($i===1): ?>
<tr><td colspan="8">Архив бош</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<a href="dashboard.php" class="btn btn-info mt-3">🏠 Dashboardке кайтуу</a>

</body>
</html>
