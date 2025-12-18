<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); 
    exit;
}

// Архивдеги сатуу жазууларын алуу
$archive_res = $conn->query("
    SELECT a.id, a.client, a.amount, a.sale_date, a.status,
           e.full_name AS employee_name,
           d.full_name AS deleted_by_name,
           a.deleted_at
    FROM sales_archive a
    LEFT JOIN employees e ON a.employee_id = e.user_id
    LEFT JOIN employees d ON a.deleted_by = d.user_id
    ORDER BY a.deleted_at DESC
");

if(!$archive_res){
    die("SQL ката: " . $conn->error);
}
?>
<?php include("header.php"); ?>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">📦 Архивдеги сатуулар</h3>
    <a href="sales_list.php" class="btn btn-back">← Артка</a>
</div>

<div class="sales-card">

    <table id="archiveTable" class="table sales-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Клиент</th>
                <th>Сумма (₺)</th>
                <th>Дата</th>
                <th>Статус</th>
                <th>Сатуучу</th>
                <th>Өчүрүлгөн убактысы</th>
                <th>Өчүргөн</th>
            </tr>
        </thead>
        <tbody>
        <?php if($archive_res && $archive_res->num_rows > 0): ?>
            <?php $i=1; while($row = $archive_res->fetch_assoc()): ?>
                <tr>
                    <td><strong>#<?= $i++ ?></strong></td>
                    <td><?= htmlspecialchars($row['client']) ?></td>
                    <td><strong><?= number_format($row['amount'],2) ?> ₺</strong></td>
                    <td><?= $row['sale_date'] ?></td>
                    <td>
                        <?php if($row['status'] == 'Completed'): ?>
                            <span class="badge badge-completed">✓ Completed</span>
                        <?php elseif($row['status'] == 'Pending'): ?>
                            <span class="badge badge-pending">⏳ Pending</span>
                        <?php else: ?>
                            <span class="badge badge-cancelled">✗ Cancelled</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['employee_name']) ?></td>
                    <td><?= $row['deleted_at'] ?></td>
                    <td><?= htmlspecialchars($row['deleted_by_name']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="8" class="text-center">Архивде берилген жок</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#archiveTable').DataTable({
        "pageLength": 10,
        "order": [[0, "desc"]]
    });
});
</script>

<?php include("footer.php"); ?>
