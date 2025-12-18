<?php
session_start();
include("../config/db.php");

// Админ гана көрө алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Бардык кызматкерлердин айлыктарын алуу
$query = "SELECT s.id, e.full_name AS employee_name, s.amount, s.month, s.year, s.status
          FROM salaries s
          LEFT JOIN employees e ON s.employee_id = e.user_id
          ORDER BY s.year DESC, s.month DESC, s.id DESC";

$result = $conn->query($query);
if(!$result){
    die("SQL ката: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>💵 Бардык айлыктар (Админ)</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<style>
.table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { border: 1px solid #333; padding: 10px; text-align: center; }
th { background: #f2f2f2; }
.status-paid { background: #d7ffd9; color: #0e7d20; }
.status-pending { background: #ffe6e6; color: #cc0000; }
.status-cancelled { background: #ffe1c4; color: #b25e00; }
.btn-dashboard { background: linear-gradient(135deg,#17a2b8,#6fd4e4); color: #fff; font-weight: 600; border-radius: 8px; padding: 6px 12px; text-decoration: none; }
</style>
</head>
<body class="container mt-4">

<h3>💵 Бардык айлыктар (Админ)</h3>

<table class="table table-bordered table-striped table-hover">
<tr>
    <th>#</th>
    <th>Кызматкер</th>
    <th>Сумма ($)</th>
    <th>Ай</th>
    <th>Жыл</th>
    <th>Статус</th>
    <th>Иш</th>
</tr>

<?php $i=1; while($row = $result->fetch_assoc()): 
    $status_class = 'status-' . strtolower($row['status']);
?>
<tr class="<?= $status_class ?>">
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($row['employee_name'] ?? '-') ?></td>
    <td><?= number_format($row['amount'],2) ?> $</td>
    <td><?= htmlspecialchars($row['month']) ?></td>
    <td><?= htmlspecialchars($row['year']) ?></td>
    <td><?= ucfirst($row['status']) ?></td>
    <td>
        <?php if($row['status'] != "archived"): ?>
            <a href="archive_salary.php?id=<?= $row['id'] ?>" onclick="return confirm('Архивге өткөрөсүңбү?')">📦 Архивге өткөрүү</a>
        <?php else: ?>
            📁 Архивде
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</table>

<a href="dashboard.php" class="btn-dashboard mt-3 d-inline-block">🏠 Dashboardке кайтуу</a>

</body>
</html>
