<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'vip_manager') {
    header("Location: ../index.php");
    exit;
}

// Жалпы VIP клиенттер саны
$total_res = $conn->query("SELECT COUNT(*) AS total FROM vip_clients");
$total = $total_res ? $total_res->fetch_assoc()['total'] : 0;

// Акыркы 5 клиент
$latest = $conn->query("SELECT * FROM vip_clients ORDER BY id DESC LIMIT 5");
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4 page-header">
    <h3>👑 VIP башкаруу</h3>
    <a href="../index.php" class="btn btn-back">← Башкы бет</a>
</div>

<!-- Горизонтал панел -->
<div class="dashboard-panel d-flex gap-3 mb-4">
    <div class="vip-card text-center">
        <h5>📋 Бардык VIP</h5>
        <a href="vip_list.php" class="btn btn-vip w-100 mt-2">Карап чыгуу</a>
    </div>
    <div class="vip-card text-center">
        <h5>➕ Жаңы VIP</h5>
        <a href="vip_add.php" class="btn btn-vip w-100 mt-2">Кошуу</a>
    </div>
    <div class="vip-card text-center">
        <h5>📦 Архив</h5>
        <a href="vip_clients_archive.php" class="btn btn-vip w-100 mt-2">Архив</a>
    </div>
    <div class="vip-card text-center">
        <h5>🚪 Чыгуу</h5>
        <a href="../logout.php" class="btn btn-vip w-100 mt-2">Чыгуу</a>
    </div>
</div>

<!-- Статистика -->
<div class="row mb-3">
    <div class="col-md-6">
        <div class="stats-card card text-center shadow-sm">
            <h6>Жалпы VIP клиенттер</h6>
            <p class="display-6"><?= $total ?></p>
        </div>
    </div>
</div>

<!-- Акыркы кошулган VIP клиенттер -->


<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#vipTable').DataTable({
        "pageLength": 5,
        "lengthMenu": [5,10,25,50],
        "order":[[0,"desc"]]
    });
});
</script>

<?php include("footer.php"); ?>
