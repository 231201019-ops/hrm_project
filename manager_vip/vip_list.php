<?php
session_start();
include("../config/db.php");
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'vip_manager'){
    header("Location: ../index.php"); exit;
}

$list = $conn->query("SELECT * FROM vip_clients ORDER BY id DESC");
?>
<?php include("header.php"); ?>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">

<div class="d-flex justify-content-between align-items-center mb-4 page-header">
    <h3>👑 Бардык VIP Клиенттер</h3>
    <a href="dashboard.php" class="btn btn-back">← Артка</a>
</div>

<div class="mb-3">
    <a href="vip_add.php" class="btn btn-vip">➕ Жаңы VIP</a>
    <a href="vip_archive_manager.php" class="btn btn-vip ms-2">📦 Архив</a>
    <a href="vip_clients_archive.php" class="btn btn-vip ms-2">🗄️ Клиенттер архиви</a>
    </div>

<div class="vip-card">
<table class="table vip-table" id="vipTable">
<thead>
<tr>
<th>ID</th>
<th>Аты</th>
<th>Компания</th>
<th>Телефон</th>
<th>Email</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($v=$list->fetch_assoc()): ?>
<tr>
<td><?= $v['id'] ?></td>
<td><?= htmlspecialchars($v['name']) ?></td>
<td><?= htmlspecialchars($v['company']) ?></td>
<td><?= htmlspecialchars($v['phone']) ?></td>
<td><?= htmlspecialchars($v['email']) ?></td>
<td>
<a href="vip_edit.php?id=<?= $v['id'] ?>" class="btn btn-warning btn-sm">✏️ Өзгөртүү</a>
<a href="vip_delete.php?id=<?= $v['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Өчүрөсүзбү?')">🗑️ Өчүрүү</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#vipTable').DataTable({ "pageLength":10, "lengthMenu":[5,10,25,50] });
});
</script>

<?php include("footer.php"); ?>
