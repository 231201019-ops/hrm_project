<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php");
    exit;
}

// Получаем текущий месяц
$current_month = date('Y-m');

// Получаем список всех сотрудников с их данными
$employees = [];

// Получаем колонки таблицы attendance
$cols = [];
$colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance'");
if($colsRes){
    while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
}

// Определяем какие колонки используются
$userCol = null;
foreach(['user_id','user','employee_id','userid'] as $c){
    if(in_array($c, $cols)) { $userCol = $c; break; }
}
if(!$userCol) $userCol = 'user_id';

$dateCol = null;
foreach(['date','attendance_date','created_at','clock_in'] as $d){
    if(in_array($d, $cols)) { $dateCol = $d; break; }
}

$inCol = null;
foreach(['clock_in','check_in','checkin'] as $c){ 
    if(in_array($c,$cols)){ $inCol=$c; break; } 
}

$outCol = null;
foreach(['clock_out','check_out','checkout'] as $c){ 
    if(in_array($c,$cols)){ $outCol=$c; break; } 
}

$hasTotal = in_array('total_hours', $cols);

// Helper: посчитать часы за месяц (работает с clock_in/clock_out и check_in/check_out)
function computeMonthlyHours($conn, $userCol, $inCol, $outCol, $current_month, $bindId){
    $hours = 0;
    
    if($inCol && $outCol && $bindId > 0){
        $sql = "SELECT SUM(TIMESTAMPDIFF(MINUTE, `{$inCol}`, COALESCE(`{$outCol}`, NOW()))/60) as hours 
                FROM attendance 
                WHERE `{$userCol}`=? AND DATE_FORMAT(`{$inCol}`,'%Y-%m')=?";
        $stmt = $conn->prepare($sql);
        if($stmt){
            $stmt->bind_param("is", $bindId, $current_month);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $hours = floatval($row['hours'] ?? 0);
        }
    }
    
    return $hours;
}

// Получаем всех сотрудников
$emp_query = "SELECT e.id, e.user_id, e.full_name, e.position, u.salary_hour 
              FROM employees e 
              LEFT JOIN users u ON e.user_id = u.id 
              ORDER BY e.full_name";
$emp_result = $conn->query($emp_query);

while($emp = $emp_result->fetch_assoc()){
    $emp_user_id = $emp['user_id'];
    $emp_id = $emp['id'];
    
    // Определяем какой ID использовать
    $bindId = ($userCol === 'employee_id') ? $emp_id : $emp_user_id;
    
    // Получаем рабочие часы за текущий месяц через employee_id
    $total_hours = computeMonthlyHours($conn, 'employee_id', $inCol, $outCol, $current_month, $emp_id);
    
    // Получаем почасовую ставку
    $hourly_rate = floatval($emp['salary_hour'] ?? 0);
    
    // Базовая зарплата
    $base_salary = $total_hours * $hourly_rate;
    
    // Корректировки отключены (в таблице salaries нет поля adjustment)
    $adjustments = 0;
    $total_payment = $base_salary;
    
    $employees[] = [
        'id' => $emp['id'],
        'user_id' => $emp['user_id'],
        'name' => $emp['full_name'],
        'position' => $emp['position'],
        'hours' => round($total_hours, 2),
        'rate' => $hourly_rate,
        'base_salary' => round($base_salary, 2),
        'adjustments' => round($adjustments, 2),
        'total' => round($total_payment, 2)
    ];
}
?>
<?php include("header.php"); ?>

<style>
.hours-hero {
    background: linear-gradient(135deg, #0d7377 0%, #055a67 100%);
    color: white;
    padding: 2rem;
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(13,115,119,0.3);
    margin-bottom: 2rem;
}
.hours-table-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    overflow: hidden;
}
.hours-table-card .card-header {
    background: linear-gradient(135deg, #0d7377, #055a67);
    color: white;
    padding: 1.25rem;
    font-weight: 600;
}
.salary-amount {
    font-weight: 600;
    color: #0d7377;
}
.adjustment-positive {
    color: #28a745;
}
.adjustment-negative {
    color: #dc3545;
}
</style>

<div class="container-fluid py-4">
    <div class="hours-hero">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h3 class="mb-2">⏱️ Рабочее время и зарплаты сотрудников</h3>
                <p class="mb-0 opacity-75">Детальная информация о часах работы и расчет заработной платы за <?= date('F Y') ?></p>
            </div>
            <a href="dashboard.php" class="btn btn-light">← Назад</a>
        </div>
    </div>

    <div class="hours-table-card">
        <div class="card-header">
            <h5 class="mb-0">👥 Список сотрудников</h5>
        </div>
        <div class="card-body">
            <?php if(empty($employees)): ?>
                <div class="text-center text-muted py-5">
                    <h4>👥</h4>
                    <p>Нет данных о сотрудниках</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="employeesTable">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Сотрудник</th>
                                <th>Должность</th>
                                <th>Часов</th>
                                <th>Ставка/час</th>
                                <th>Базовая зарплата</th>
                                <th>Корректировки</th>
                                <th>Всего к выплате</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($employees as $index => $emp): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><strong><?= htmlspecialchars($emp['name']) ?></strong></td>
                                <td><?= htmlspecialchars($emp['position'] ?? '—') ?></td>
                                <td><span class="badge bg-info"><?= $emp['hours'] ?> ч</span></td>
                                <td><?= number_format($emp['rate'], 2) ?> ₽</td>
                                <td class="salary-amount"><?= number_format($emp['base_salary'], 2) ?> ₽</td>
                                <td>
                                    <?php if($emp['adjustments'] > 0): ?>
                                        <span class="adjustment-positive">+<?= number_format($emp['adjustments'], 2) ?> ₽</span>
                                    <?php elseif($emp['adjustments'] < 0): ?>
                                        <span class="adjustment-negative"><?= number_format($emp['adjustments'], 2) ?> ₽</span>
                                    <?php else: ?>
                                        <span class="text-muted">0.00 ₽</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong class="salary-amount"><?= number_format($emp['total'], 2) ?> ₽</strong></td>
                                <td>
                                    <a href="add_salary.php?employee_id=<?= $emp['user_id'] ?>" 
                                       class="btn btn-sm btn-success" 
                                       title="Добавить выплату">
                                        💰
                                    </a>
                                    <a href="employee_detail.php?id=<?= $emp['user_id'] ?>" 
                                       class="btn btn-sm btn-primary" 
                                       title="Подробнее">
                                        👁️
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr>
                                <th colspan="5" class="text-end">ИТОГО:</th>
                                <th><?= number_format(array_sum(array_column($employees, 'base_salary')), 2) ?> ₽</th>
                                <th><?= number_format(array_sum(array_column($employees, 'adjustments')), 2) ?> ₽</th>
                                <th><strong><?= number_format(array_sum(array_column($employees, 'total')), 2) ?> ₽</strong></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">

<script>
$(document).ready(function() {
    $('#employeesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.5/i18n/ru.json'
        },
        order: [[7, 'desc']], // Сортировка по общей сумме
        pageLength: 25
    });
});
</script>

<?php include("footer.php"); ?>
