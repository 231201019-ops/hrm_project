<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'project_manager'){
    header("Location: ../index.php");
    exit;
}

// Архив таблицасынан маалымат алуу
$result = $conn->query("
    SELECT p.id, p.name, p.client, p.start_date, p.end_date, p.status, e.full_name AS manager
    FROM projects_archive p
    LEFT JOIN employees e ON p.project_manager_id = e.user_id
    ORDER BY p.start_date DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Архивге сакталган проекттер</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
</head>
<body class="container mt-4">

<h3>📦 Архивге сакталган проекттер</h3>

<table id="projectsTable" class="table table-striped table-bordered">
<thead>
<tr>
<th>#</th>
<th>Проект аты</th>
<th>Клиент</th>
<th>Башталыш</th>
<th>Аяктоо</th>
<th>Статус</th>
<th>Жооптуу менеджер</th>
</tr>
</thead>
<tbody>
<?php $i=1; while($row=$result->fetch_assoc()): ?>
<tr>
<td><?= $i++ ?></td>
<td><?= htmlspecialchars($row['name']) ?></td>
<td><?= htmlspecialchars($row['client']) ?></td>
<td><?= $row['start_date'] ?></td>
<td><?= $row['end_date'] ?></td>
<td><?= ucfirst($row['status']) ?></td>
<td><?= htmlspecialchars($row['manager']) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<a href="dashboard.php" class="btn btn-primary mt-2">Dashboardке кайтуу</a>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#projectsTable').DataTable({
        "pageLength": 10
    });
});
</script>
</body>
</html>
