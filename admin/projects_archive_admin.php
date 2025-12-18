<?php
session_start();
include("../config/db.php");

// Админ гана кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Архивдеги проекттерди алуу
// Эгер projects_archive таблицаңда manager_id жок болсо, аны кошуу керек (INT)
// Ал эми менеджердин аты employees таблицасынан чыгат
$query = "SELECT p.id, p.name AS project_name, p.client, p.start_date, p.end_date, p.status, 
                 p.deleted_at, p.deleted_by, e.full_name AS manager_name
          FROM projects_archive p
          LEFT JOIN employees e ON p.manager_id = e.user_id
          ORDER BY p.deleted_at DESC";

$result = $conn->query($query);
if(!$result){
    die("SQL ката архивден тартууда: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>📦 Проекттер архиви</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
<style>
body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif; padding: 20px;}
h3 { text-align: center; margin-bottom: 25px; color: #1f3b60; font-weight: 600;}
.table { background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 6px 18px rgba(0,0,0,0.1);}
.table th { background-color: #1f3b60; color: #fff; text-align: center; font-weight: 600;}
.table td { text-align: center; vertical-align: middle;}
.table-striped tbody tr:nth-of-type(odd) { background-color: #f2f4f7;}
.table-hover tbody tr:hover { background-color: #d0e2ff; transition: 0.3s;}
.btn-dashboard { background: linear-gradient(135deg,#17a2b8,#6fd4e4); color: #fff; font-weight: 600; border-radius: 8px; padding: 6px 12px; text-decoration: none;}
</style>
</head>
<body>
<div class="container">
<h3>📦 Проекттер архиви</h3>

<table id="archiveTable" class="table table-bordered table-striped table-hover">
    <thead>
        <tr>
            <th>#</th>
            <th>Проект аты</th>
            <th>Клиент</th>
            <th>Жооптуу менеджер</th>
            <th>Башталышы</th>
            <th>Аякталышы</th>
            <th>Статус</th>
            <th>Өчүрүлгөн убактысы</th>
            <th>Өчүргөн</th>
        </tr>
    </thead>
    <tbody>
        <?php $i=1; while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['project_name']) ?></td>
            <td><?= htmlspecialchars($row['client']) ?></td>
            <td><?= htmlspecialchars($row['manager_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['start_date']) ?></td>
            <td><?= htmlspecialchars($row['end_date']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td><?= htmlspecialchars($row['deleted_at']) ?></td>
            <td><?= htmlspecialchars($row['deleted_by'] ?? '-') ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if($i === 1): ?>
        <tr><td colspan="9">Архив бош</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<a href="dashboard.php" class="btn-dashboard mt-3 d-inline-block">🏠 Dashboardке кайтуу</a>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#archiveTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [5,10,25,50],
        "order": [[7,"desc"]]
    });
});
</script>
</body>
</html>
