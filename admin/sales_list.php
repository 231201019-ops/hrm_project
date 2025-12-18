<?php
session_start();
include("../config/db.php");

// Админ гана кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Сатуу жазууларын алуу, кызматкердин атын employees таблицасынан тартуу
$query = "SELECT s.id, s.client, s.amount, s.sale_date, s.status, e.full_name AS employee_name
          FROM sales s
          LEFT JOIN employees e ON s.employee_id = e.user_id
          ORDER BY s.sale_date DESC";

$result = $conn->query($query);
if(!$result){
    die("SQL ката: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>📄 Бардык сатуу жазуулары</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
</head>
<body class="p-4">
<div class="container">
<h3>📄 Бардык сатуу жазуулары (Админ)</h3>

<table id="salesTable" class="table table-bordered table-striped table-hover">
<thead class="table-dark">
<tr>
    <th>#</th>
    <th>Клиент</th>
    <th>Кызматкер</th>
    <th>Сумма ($)</th>
    <th>Дата</th>
    <th>Статус</th>
</tr>
</thead>
<tbody>
<?php $i=1; while($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($row['client']) ?></td>
    <td><?= htmlspecialchars($row['employee_name'] ?? '-') ?></td>
    <td><?= number_format($row['amount'],2) ?> $</td>
    <td><?= htmlspecialchars($row['sale_date']) ?></td>
    <td><?= htmlspecialchars($row['status']) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<a href="dashboard.php" class="btn btn-info mt-3">🏠 Dashboardке кайтуу</a>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#salesTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [5,10,25,50],
        "order": [[4,"desc"]]
    });
});
</script>
</body>
</html>
