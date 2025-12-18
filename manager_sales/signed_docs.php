<?php
session_start();
include("../config/db.php");

$has_contracts = false;
$res = null;
$check1 = $conn->query("SHOW TABLES LIKE 'contracts'");
if($check1 && $check1->num_rows > 0){
    $check2 = $conn->query("SHOW TABLES LIKE 'signed_documents'");
    if($check2 && $check2->num_rows > 0){
        $has_contracts = true;
        $res = $conn->query("SELECT sd.id, c.file_path AS contract_file, sd.signed_file, sd.signed_at 
                             FROM signed_documents sd
                             JOIN contracts c ON sd.contract_id = c.id
                             ORDER BY sd.signed_at DESC");
    }
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">✍️ Кол коюлган документтер</h3>
    <a href="dashboard.php" class="btn btn-back">← Артка</a>
</div>

<div class="mb-3">
    <a href="signed_docs_add.php" class="btn btn-sales-primary">➕ Документ кошуу</a>
</div>

<div class="sales-card">
    <?php if($has_contracts && $res && $res->num_rows > 0): ?>
    <table class="table sales-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Договор</th>
                <th>Кол коюлган файл</th>
                <th>Дата</th>
            </tr>
        </thead>
        <tbody>
            <?php while($res && $row = $res->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?= $row['id'] ?></strong></td>
                <td><a href="<?= $row['contract_file'] ?>" target="_blank" class="btn btn-sm btn-sales-primary">🔍 Көрүү</a></td>
                <td><a href="<?= $row['signed_file'] ?>" target="_blank" class="btn btn-sm btn-success">📥 Жүктөө</a></td>
                <td><?= $row['signed_at'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="alert alert-info">
        <h5>⚠️ Таблица договоров жок</h5>
        <p>Бул бөлүм иштеши үчүн администратор договорлор таблицасын түзүшү керек.</p>
    </div>
    <?php endif; ?>
</div>

<?php include("footer.php"); ?>
