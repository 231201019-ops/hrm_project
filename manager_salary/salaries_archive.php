<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php");
    exit;
}

$archive = $conn->query("
    SELECT 
        a.id,
        a.employee_id,
        a.amount,
        a.month,
        a.year,
        a.status,
        a.deleted_at,
        u.username AS deleted_by_user,
        e.full_name AS employee_name
    FROM salaries_archive a
    LEFT JOIN users u ON a.deleted_by = u.id
    LEFT JOIN employees e ON a.employee_id = e.user_id
    ORDER BY a.id DESC
");
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
<h3>📦 Архивдеги айлыктар</h3>
<a href="salaries_list.php" class="btn btn-outline-secondary">← Артка</a>
</div>

<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>#</th>
    <th>Кызматкер</th>
    <th>Сумма</th>
    <th>Ай</th>
    <th>Жыл</th>
    <th>Статус</th>
    <th>Өчүрүлгөн убакыт</th>
    <th>Ким өчүрдү</th>
</tr>
</thead>
<tbody>

<?php 
$months = ['','Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
while($row = $archive->fetch_assoc()): 
    $m = intval($row['month']);
    if($m < 1 || $m > 12){
        if(!empty($row['deleted_at'])){
            $m = intval(date('n', strtotime($row['deleted_at'])));
        }
    }
    $month_name = ($m >= 1 && $m <= 12) ? $months[$m] : '-';
?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= htmlspecialchars($row['employee_name']) ?></td>
    <td>$<?= number_format($row['amount'], 2) ?></td>
    <td><?= $month_name ?></td>
    <td><?= htmlspecialchars($row['year']) ?></td>
    <td><?= htmlspecialchars($row['status']) ?></td>
    <td><?= $row['deleted_at'] ?></td>
    <td><?= htmlspecialchars($row['deleted_by_user']) ?></td>
</tr>
<?php endwhile; ?>

</tbody>
</table>

<?php include("footer.php"); ?>
