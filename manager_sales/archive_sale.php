<?php
session_start();
include("../config/db.php");
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); exit;
}

$archive_res = $conn->query("
    SELECT a.*, e.full_name AS employee_name, d.full_name AS deleted_by_name
    FROM sales_archive a
    LEFT JOIN employees e ON a.employee_id = e.user_id
    LEFT JOIN employees d ON a.deleted_by = d.user_id
    ORDER BY a.deleted_at DESC
");
?>
<!DOCTYPE html>
<html>
<head>
<title>Архив сатуулар</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
<h3>📦 Архив сатуулар</h3>

<table id="archiveTable" class="table table-striped table-bordered">
<thead>
<tr>
<th>ID</th>
<th>Клиент</th>
<th>Сумма</th>
<th>Дата</th>
<th>Менеджер</th>
<th>Өчүргөн</th>
<th>Өчүрүлгөн убакыт</th>
</tr>
</thead>
<tbody>
<?php if($archive_res->num_rows>0): while($row=$archive_res->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['client']) ?></td>
<td><?= number_format($row['amount'],2) ?> $</td>
<td><?= $row['sale_date'] ?></td>
<td><?= htmlspecialchars($row['employee_name'] ?? '–') ?></td>
<td><?= htmlspecialchars($row['deleted_by_name'] ?? '–') ?></td>
<td><?= $row['deleted_at'] ?></td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="7" class="text-center">Маалымат жок</td></tr>
<?php endif; ?>
</tbody>
</table>

<a href="sales_list.php" class="btn btn-primary mt-3">🡸 Sales Dashboardке кайтуу</a>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#archiveTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [5,10,25,50],
        "order": [[6,"desc"]]
    });
});
</script>
</div>
</body>
</html>
