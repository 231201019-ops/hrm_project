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

// Проверяем существование таблицы sales
$sales_exist = false;
$check = $conn->query("SHOW TABLES LIKE 'sales'");
if($check && $check->num_rows > 0){
    $sales_exist = true;
}

// Получаем продажи сотрудника
$sales = [];
$total_amount = 0;
$total_sales = 0;

if($sales_exist && $emp_id){
    $query = "SELECT * FROM sales WHERE employee_id = $emp_id ORDER BY sale_date DESC, id DESC";
    $result = $conn->query($query);
    if($result){
        while($row = $result->fetch_assoc()){
            $sales[] = $row;
            $total_amount += floatval($row['amount'] ?? 0);
            $total_sales++;
        }
    }
}

include("header.php");
?>

<style>
.sales-hero {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    padding: 2rem;
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(40,167,69,0.3);
    margin-bottom: 2rem;
}
.sales-stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border-left: 4px solid #28a745;
}
.sales-stat-label {
    color: #6c757d;
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}
.sales-stat-value {
    font-size: 2rem;
    font-weight: 600;
    color: #28a745;
}
.sales-table-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    overflow: hidden;
}
.sales-table-card .card-header {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 1.25rem;
    font-weight: 600;
}
</style>

<div class="container py-4">
    <div class="sales-hero">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h3 class="mb-2">💰 Мои продажи</h3>
                <p class="mb-0 opacity-75">Отслеживайте свои достижения в продажах</p>
            </div>
            <a href="dashboard.php" class="btn btn-light">← Назад</a>
        </div>
    </div>

    <?php if(!$sales_exist): ?>
        <div class="alert alert-warning">
            <strong>⚠️ Внимание:</strong> Таблица продаж не найдена в системе. Обратитесь к администратору.
        </div>
    <?php elseif(!$emp_id): ?>
        <div class="alert alert-info">
            <strong>ℹ️ Информация:</strong> Ваш профиль сотрудника не найден. Обратитесь к менеджеру.
        </div>
    <?php else: ?>

    <!-- Статистика -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="sales-stat-card">
                <div class="sales-stat-label">Всего продаж</div>
                <div class="sales-stat-value"><?= $total_sales ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="sales-stat-card">
                <div class="sales-stat-label">Общая сумма</div>
                <div class="sales-stat-value"><?= number_format($total_amount, 2) ?> ₽</div>
            </div>
        </div>
    </div>

    <!-- Таблица продаж -->
    <div class="sales-table-card">
        <div class="card-header">
            <h5 class="mb-0">📋 Список продаж</h5>
        </div>
        <div class="card-body">
            <?php if(empty($sales)): ?>
                <div class="text-center text-muted py-5">
                    <h4>📦</h4>
                    <p>У вас пока нет продаж</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="salesTable">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Дата</th>
                                <th>Клиент</th>
                                <th>Продукт/Услуга</th>
                                <th>Сумма</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($sales as $index => $sale): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($sale['sale_date'] ?? date('Y-m-d')) ?></td>
                                <td><?= htmlspecialchars($sale['client_name'] ?? $sale['customer_name'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($sale['product'] ?? $sale['service'] ?? $sale['description'] ?? '—') ?></td>
                                <td class="fw-bold text-success"><?= number_format(floatval($sale['amount'] ?? 0), 2) ?> ₽</td>
                                <td>
                                    <?php 
                                    $status = $sale['status'] ?? 'pending';
                                    $badge_class = $status === 'completed' ? 'success' : ($status === 'pending' ? 'warning' : 'secondary');
                                    $status_text = $status === 'completed' ? 'Завершено' : ($status === 'pending' ? 'В обработке' : $status);
                                    ?>
                                    <span class="badge bg-<?= $badge_class ?>"><?= htmlspecialchars($status_text) ?></span>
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
    $('#salesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.5/i18n/ru.json'
        },
        order: [[1, 'desc']]
    });
});
</script>

<?php include("footer.php"); ?>
