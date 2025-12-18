<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php");
    exit;
}

// Проверка наличия таблицы
$table_check = $conn->query("SHOW TABLES LIKE 'contracts'");
if($table_check && $table_check->num_rows > 0){
    $contracts = $conn->query("
        SELECT c.id, e.full_name AS fullname, c.file_path, c.uploaded_at 
        FROM contracts c 
        LEFT JOIN employees e ON c.employee_id = e.id 
        ORDER BY c.uploaded_at DESC
    ");
} else {
    $contracts = false;
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">📄 Договорлор</h3>
    <a href="dashboard.php" class="btn btn-back">← Артка</a>
</div>

<div class="mb-3">
    <a href="contracts_add.php" class="btn btn-sales-primary">➕ Договор кошуу</a>
</div>

<div class="sales-card">
    <?php if($contracts && $contracts->num_rows > 0): ?>
    <table class="table sales-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Кызматкер</th>
                <th>Файл</th>
                <th>Жүктөлгөн убакыт</th>
            </tr>
        </thead>
        <tbody>
            <?php while($c = $contracts->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?= $c['id'] ?></strong></td>
                <td><?= htmlspecialchars($c['fullname']) ?></td>
                <td>
                    <?php if($c['file_path']): ?>
                    <a href="<?= $c['file_path'] ?>" target="_blank" class="btn btn-sm btn-sales-primary">📥 Ачуу</a>
                    <?php endif; ?>
                </td>
                <td><?= $c['uploaded_at'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="alert alert-info">
        <h5>⚠️ Бул функция азырче жеткиликсиз</h5>
        <p>Договорлор үчүн таблица дазилбаш керек. Администраторго катташыңыз.</p>
    </div>
    <?php endif; ?>
</div>

<?php include("footer.php"); ?>
