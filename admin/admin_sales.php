<?php
include '../config/db.php';

// Админ гана кире алат
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

// Бардык сатууларды алуу, кызматкердин атын кошуу
$sql = "SELECT s.id, s.client, s.amount, s.sale_date, s.status, e.full_name AS employee_name
        FROM manager_sales s
        LEFT JOIN employees e ON s.employee_id = e.user_id
        ORDER BY s.id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="kg">
<head>
    <meta charset="UTF-8">
    <title>Админ – Сатуулар</title>
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #333; padding: 10px; text-align: center; }
        th { background: #f2f2f2; }
        .archived { background: #ffe1c4; color: #b25e00; }
        .completed { background: #d7ffd9; color: #0e7d20; }
        .pending { background: #ffe6e6; color: #cc0000; }
    </style>
</head>
<body>

<h2>📦 Сатуулар тизмеси (Админ)</h2>

<table>
    <tr>
        <th>ID</th>
        <th>Кызматкер</th>
        <th>Клиент</th>
        <th>Сумма ($)</th>
        <th>Дата</th>
        <th>Статус</th>
        <th>Иш</th>
    </tr>

    <?php while($row = $result->fetch_assoc()): 
        $statusClass = strtolower($row['status']);
    ?>
    <tr class="<?= $statusClass ?>">
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['employee_name'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['client']) ?></td>
        <td><?= number_format($row['amount'], 2) ?> $</td>
        <td><?= htmlspecialchars($row['sale_date']) ?></td>
        <td><strong><?= htmlspecialchars($row['status']) ?></strong></td>
        <td>
            <?php if ($row['status'] != "Archived"): ?>
                <a href="archive_sale.php?id=<?= $row['id'] ?>"
                   onclick="return confirm('Архивге жөнөтөсүңбү?')">📦 Архивге өткөрүү</a>
            <?php else: ?>
                📁 Архивде
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<a href="dashboard.php">🏠 Dashboardке кайтуу</a>
</body>
</html>
