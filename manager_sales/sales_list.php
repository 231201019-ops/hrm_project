<?php
session_start();
include("../config/db.php");

// Текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); exit;
}

// Бардык сатууларды алуу
$result = $conn->query("
    SELECT
        s.*,
        COALESCE(e_id.full_name, e_uid.full_name, u.fullname, u.username) AS employee_name
    FROM sales s
    LEFT JOIN employees e_uid ON s.employee_id = e_uid.user_id
    LEFT JOIN employees e_id  ON s.employee_id = e_id.id
    LEFT JOIN users u ON s.employee_id = u.id
    ORDER BY s.id DESC
");

if(!$result) die("SQL ката: ".$conn->error);
?>
<?php include("header.php"); ?>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">📋 Бардык сатуулар</h3>
    <a href="dashboard.php" class="btn btn-back">← Артка</a>
</div>

<div class="mb-3">
    <a href="sales_add.php" class="btn btn-sales-primary">➕ Жаңы сатуу</a>
</div>

<div class="sales-card">
    <table id="salesTable" class="table sales-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Клиент</th>
                <th>Сумма</th>
                <th>Дата</th>
                <th>Кызматкер</th>
                <th>Статус</th>
                <th>Иш-аракет</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?= $row['id'] ?></strong></td>
                <td><?= htmlspecialchars($row['client']) ?></td>
                <td><strong><?= number_format($row['amount'],2) ?> ₺</strong></td>
                <td><?= $row['sale_date'] ?></td>
                <td><?= htmlspecialchars($row['employee_name'] ?? '–') ?></td>
                <td>
                    <?php if($row['status'] == 'Completed'): ?>
                        <span class="badge badge-completed">✓ Completed</span>
                    <?php elseif($row['status'] == 'Pending'): ?>
                        <span class="badge badge-pending">⏳ Pending</span>
                    <?php else: ?>
                        <span class="badge badge-cancelled">✗ Cancelled</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="sales_edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">✏️ Өзгөртүү</a>
                    <a href="sales_delete.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Чын эле өчүрөсүзбү?')">🗑️ Өчүрүү</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    $('#salesTable').DataTable({
        "pageLength":10,
        "lengthMenu":[5,10,25,50],
        "order":[[0,"desc"]]
    });
});
</script>

<?php include("footer.php"); ?>
