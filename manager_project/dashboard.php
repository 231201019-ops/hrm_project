<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'project_manager'){
    header("Location: ../index.php"); 
    exit;
}

$msg = "";

// Session’дагы user_id
$session_user_id = $_SESSION['user_id'] ?? 0;

// Project manager id табуу
$manager_res = $conn->query("SELECT id FROM project_managers WHERE user_id=$session_user_id LIMIT 1");
$manager = $manager_res->fetch_assoc();
$manager_id = $manager['id'] ?? NULL;

// -------------------------
// Жаңы проект кошуу
// -------------------------
if(isset($_POST['add_project'])){
    $name        = trim($_POST['name']);
    $client      = trim($_POST['client']);
    $start_date  = trim($_POST['start_date']);
    $end_date    = trim($_POST['end_date']);
    $status      = trim($_POST['status']);

    if($name && $client && $manager_id){
        $stmt = $conn->prepare("INSERT INTO projects (name, client, start_date, end_date, status, project_manager_id) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("sssssi",$name,$client,$start_date,$end_date,$status,$manager_id);
        if($stmt->execute()){
            $msg = "<div class='alert alert-success'>Проект ийгиликтүү кошулду!</div>";
        } else $msg = "<div class='alert alert-danger'>Ката чыкты: ".$stmt->error."</div>";
        $stmt->close();
    } else {
        $msg = "<div class='alert alert-warning'>Проект аты, клиент жана менеджер толтурулсун!</div>";
    }
}

// Бардык проекттер
$result = $conn->query("SELECT * FROM projects ORDER BY id DESC");
$total_projects = $conn->query("SELECT COUNT(*) as total FROM projects")->fetch_assoc()['total'];
$status_counts = $conn->query("SELECT status, COUNT(*) as count FROM projects GROUP BY status");

$page = $_GET['page'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html>
<head>
<title>Project Manager Dashboard</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
<style>
body { display:flex; min-height:100vh; background:#f0f2f5; }
.sidebar { width:220px; background:#343a40; color:#fff; padding:20px; }
.sidebar a { color:#fff; text-decoration:none; display:block; margin:10px 0; }
.sidebar a:hover { background:#495057; border-radius:5px; padding-left:10px; }
.content { flex:1; padding:20px; }
.card { margin-bottom:20px; }
h5 { font-weight:600; }
</style>
</head>
<body>

<div class="sidebar">
<h4>Меню</h4>
<a href="?page=dashboard">Dashboard</a>
<a href="?page=add">Жаңы проект кошуу</a>
<a href="?page=list">Бардык проекттер</a>
<a href="?page=archive">Архив</a>
<a href="../logout.php">Чыгуу</a>
</div>

<div class="content">
<h3>Project Manager Dashboard</h3>
<?= $msg ?>

<?php if($page=='dashboard'): ?>
<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm text-center p-3">
            <h5>Бардык проекттер</h5>
            <p class="display-6"><?= $total_projects ?></p>
            <a href="?page=list" class="btn btn-primary btn-sm">Карап чыгуу</a>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card shadow-sm p-3">
            <h5>Status боюнча сан</h5>
            <ul class="list-group">
            <?php while($s = $status_counts->fetch_assoc()): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars($s['status'] ?? 'Белгиленген эмес') ?>
                    <span class="badge bg-primary rounded-pill"><?= $s['count'] ?></span>
                </li>
            <?php endwhile; ?>
            </ul>
        </div>
    </div>
</div>

<?php elseif($page=='add'): ?>
<div class="card shadow col-md-6">
<div class="card-body">
<h5>Жаңы проект кошуу</h5>
<form method="POST">
<div class="mb-2">
<label>Проект аты</label>
<input type="text" name="name" class="form-control" required>
</div>
<div class="mb-2">
<label>Клиент</label>
<input type="text" name="client" class="form-control" required>
</div>
<div class="mb-2">
<label>Башталыш күнү</label>
<input type="date" name="start_date" class="form-control">
</div>
<div class="mb-2">
<label>Аяктоо күнү</label>
<input type="date" name="end_date" class="form-control">
</div>
<div class="mb-2">
<label>Status</label>
<select name="status" class="form-control">
<option value="Planned">Planned</option>
<option value="Ongoing">Ongoing</option>
<option value="Completed">Completed</option>
</select>
</div>
<button class="btn btn-success w-100 mt-2" type="submit" name="add_project">Кошуу</button>
</form>
</div></div>

<?php elseif($page=='list'): ?>
<div class="card shadow">
<div class="card-body">
<h5>Бардык проекттер</h5>
<table id="projectsTable" class="table table-striped table-bordered">
<thead>
<tr>
<th>ID</th>
<th>Проект аты</th>
<th>Клиент</th>
<th>Башталыш</th>
<th>Аяктоо</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row=$result->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['name'] ?? '') ?></td>
<td><?= htmlspecialchars($row['client'] ?? '') ?></td>
<td><?= htmlspecialchars($row['start_date'] ?? '') ?></td>
<td><?= htmlspecialchars($row['end_date'] ?? '') ?></td>
<td>
<?php 
$status_color = ['Planned'=>'warning','Ongoing'=>'info','Completed'=>'success'];
$color = $status_color[$row['status']] ?? 'secondary';
?>
<span class="badge bg-<?= $color ?>"><?= htmlspecialchars($row['status']) ?></span>
</td>
<td>
<a href="project_details.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm">View</a>
<a href="edit_project.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
<a href="delete_project.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Чын эле өчүрөсүзбү?')">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div></div>

<?php elseif($page=='archive'): ?>
<div class="card shadow">
<div class="card-body">
<h5>Архивге көчүрүлгөн проекттер</h5>
<?php 
$archive_res = $conn->query("SELECT * FROM projects_archive ORDER BY id DESC");
?>
<table id="archiveTable" class="table table-striped table-bordered">
<thead>
<tr>
<th>ID</th>
<th>Проект аты</th>
<th>Клиент</th>
<th>Башталыш</th>
<th>Аяктоо</th>
<th>Status</th>
<th>Deleted By</th>
<th>Deleted At</th>
</tr>
</thead>
<tbody>
<?php while($row = $archive_res->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['name']) ?></td>
<td><?= htmlspecialchars($row['client']) ?></td>
<td><?= htmlspecialchars($row['start_date']) ?></td>
<td><?= htmlspecialchars($row['end_date']) ?></td>
<td><?= htmlspecialchars($row['status']) ?></td>
<td><?= htmlspecialchars($row['deleted_by'] ?? '') ?></td>
<td><?= htmlspecialchars($row['deleted_at'] ?? '') ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div></div>

<?php endif; ?>

<footer class="mt-4"><hr>© 2025 HRMS. Бардык укуктар корголгон.</footer>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#projectsTable, #archiveTable').DataTable({
        "pageLength":10,
        "lengthMenu":[5,10,25,50],
        "order":[[0,"desc"]]
    });
});
</script>
</body>
</html>
