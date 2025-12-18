<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php"); 
    exit;
}

// Бардык айлык жазуулар
$salaries = $conn->query("
    SELECT s.id, s.amount, s.month, s.year, s.status, s.created_at, e.full_name
    FROM salaries s
    JOIN employees e ON s.employee_id = e.user_id
    ORDER BY s.id DESC
");
?>
<?php include("header.php"); ?>
<style>
.table th, .table td { vertical-align: middle !important; }
.btn-group a { margin-right:5px; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>💵 Бардык Айлыктар</h3>
    <div>
        <a href="dashboard.php" class="btn btn-outline-secondary me-2">← Артка</a>
        <a href="../logout.php" class="btn btn-danger">🚪 Чыгуу</a>
    </div>
</div>

<div class="mb-3">
    <a href="add_salary.php" class="btn btn-primary">➕ Айлык кошуу</a>
</div>

<table class="table table-bordered table-striped table-hover">
<thead class="table-dark">
<tr>
    <th>#</th>
    <th>Кызматкер</th>
    <th>Сумма</th>
    <th>Ай</th>
    <th>Жыл</th>
    <th>Статус</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php if($salaries && $salaries->num_rows>0): ?>
    <?php while($row = $salaries->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['full_name']) ?></td>
        <td>$<?= number_format($row['amount'],2) ?></td>
        <td>
            <?php
            $mval = isset($row['month']) ? (int)$row['month'] : 0;
            $months = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
            if($mval >= 1 && $mval <= 12){
                echo htmlspecialchars($months[$mval]);
            } else {
                // Fallback: derive from created_at if available
                $created = $row['created_at'] ?? null;
                if($created){
                    $idx = (int)date('n', strtotime($created));
                    echo htmlspecialchars($months[$idx] ?? $idx);
                } else {
                    echo '—';
                }
            }
            ?>
        </td>
        <td><?= htmlspecialchars($row['year']) ?></td>
        <td>
            <?php 
            $status_color = ['pending'=>'warning','paid'=>'success','cancelled'=>'danger'];
            $color = $status_color[strtolower($row['status'])] ?? 'secondary';
            ?>
            <span class="badge bg-<?= $color ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
        </td>
        <td class="btn-group">
            <a href="edit_salary.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">✏ Edit</a>
            <a href="delete_salary.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Чын эле өчүрөсүзбү?')">🗑 Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="7" class="text-center">Айлык жазуулар табылган жок</td>
</tr>
<?php endif; ?>
</tbody>
</table>

<?php include("footer.php"); ?>
