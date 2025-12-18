<?php
session_start();
include("../config/db.php");

// VIP менеджер гана кире алат
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'vip_manager') {
    header("Location: ../index.php");
    exit;
}

$manager_id = $_SESSION['user_id']; // сессиядан менеджер ID

$stmt = $conn->prepare("SELECT * FROM vip_clients_archive 
                        WHERE deleted_by = ? 
                        ORDER BY deleted_at DESC");
$stmt->bind_param("i", $manager_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4 page-header">
    <h3>📦 VIP Архив (менеджер)</h3>
    <a href="vip_list.php" class="btn btn-back">← Артка</a>
</div>

<div class="vip-card">
<table class="table vip-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Аты</th>
            <th>Компания</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Өчүрүлгөн убактысы</th>
        </tr>
    </thead>
    <tbody>
        <?php $i=1; while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['company']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['deleted_at'] ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if($i === 1): ?>
        <tr>
            <td colspan="6">Архив бош</td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php include("footer.php"); ?>
