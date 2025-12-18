<?php
session_start();
include(__DIR__ . "/../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee'){
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$fullname = $_SESSION['fullname'] ?? $_SESSION['user']['fullname'] ?? 'Employee';

// Получаем ID сотрудника из таблицы employees
$emp_id = null;
$emp_res = $conn->query("SELECT id FROM employees WHERE user_id = $user_id LIMIT 1");
if($emp_res && $emp_row = $emp_res->fetch_assoc()){
    $emp_id = $emp_row['id'];
}

// Проверяем существование таблицы contracts
$contracts_exist = false;
$check = $conn->query("SHOW TABLES LIKE 'contracts'");
if($check && $check->num_rows > 0){
    $contracts_exist = true;
}

// Получаем контракты сотрудника
$contracts = [];
$total_contracts = 0;
$active_contracts = 0;

if($contracts_exist && $emp_id){
    $query = "SELECT * FROM contracts WHERE employee_id = $emp_id ORDER BY uploaded_at DESC, id DESC";
    $result = $conn->query($query);
    if($result){
        while($row = $result->fetch_assoc()){
            $contracts[] = $row;
            $total_contracts++;
            $active_contracts++;
        }
    }
}

include("header.php");
?>

<style>
.contracts-hero {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    padding: 2rem;
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,123,255,0.3);
    margin-bottom: 2rem;
}
.contracts-stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border-left: 4px solid #007bff;
}
.contracts-stat-label {
    color: #6c757d;
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}
.contracts-stat-value {
    font-size: 2rem;
    font-weight: 600;
    color: #007bff;
}
.contracts-table-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    overflow: hidden;
}
.contracts-table-card .card-header {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    padding: 1.25rem;
    font-weight: 600;
}
.contract-file-link {
    color: #007bff;
    text-decoration: none;
    font-weight: 500;
}
.contract-file-link:hover {
    text-decoration: underline;
}
</style>

<div class="container py-4">
    <div class="contracts-hero">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h3 class="mb-2">📄 Мои контракты</h3>
                <p class="mb-0 opacity-75">Управляйте своими контрактами и соглашениями</p>
            </div>
            <a href="dashboard.php" class="btn btn-light">← Назад</a>
        </div>
    </div>

    <?php if(!$contracts_exist): ?>
        <div class="alert alert-warning">
            <strong>⚠️ Внимание:</strong> Таблица контрактов не найдена в системе. Обратитесь к администратору.
        </div>
    <?php elseif(!$emp_id): ?>
        <div class="alert alert-info">
            <strong>ℹ️ Информация:</strong> Ваш профиль сотрудника не найден. Обратитесь к менеджеру.
        </div>
    <?php else: ?>

    <!-- Статистика -->
    <div class="row g-3 mb-4">
        <div class="col-md-12">
            <div class="contracts-stat-card">
                <div class="contracts-stat-label">Всего контрактов</div>
                <div class="contracts-stat-value"><?= $total_contracts ?></div>
            </div>
        </div>
    </div>

    <!-- Таблица контрактов -->
    <div class="contracts-table-card">
        <div class="card-header">
            <h5 class="mb-0">📋 Список контрактов</h5>
        </div>
        <div class="card-body">
            <?php if(empty($contracts)): ?>
                <div class="text-center text-muted py-5">
                    <h4>📄</h4>
                    <p>У вас пока нет контрактов</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="contractsTable">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>ID контракта</th>
                                <th>Дата загрузки</th>
                                <th>Документ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($contracts as $index => $contract): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-semibold">#<?= htmlspecialchars($contract['id']) ?></td>
                                <td><?= htmlspecialchars($contract['uploaded_at'] ?? date('Y-m-d H:i:s')) ?></td>
                                <td>
                                    <?php if(!empty($contract['file_path'])): ?>
                                        <a href="<?= htmlspecialchars($contract['file_path']) ?>" 
                                           target="_blank" 
                                           class="contract-file-link">
                                            📎 Открыть документ
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Нет файла</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php endif; ?>
</div>

<script>
$(document).ready(function() {
    $('#contractsTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.5/i18n/ru.json'
        },
        order: [[1, 'desc']]
    });
});
</script>

<?php include("footer.php"); ?>
