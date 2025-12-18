<?php
session_start();
include("../config/db.php");

// Текшерүү: гана Salary Manager кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php");
    exit;
}

// Жалпы кызматкерлер
$emp_res = $conn->query("SELECT COUNT(*) as total FROM employees");
$emp_row = $emp_res->fetch_assoc();

// Орточо айлык
$avg_res = $conn->query("SELECT AVG(amount) as avg_salary FROM salaries WHERE status='paid'");
$avg_row = $avg_res->fetch_assoc();

// Айлык боюнча график
$salary_data = [];
$labels = [];
$result = $conn->query("
    SELECT month, SUM(amount) as total_salary 
    FROM salaries 
    WHERE status='paid'
    GROUP BY month
    ORDER BY FIELD(month,'January','February','March','April','May','June','July','August','September','October','November','December')
");
while($row = $result->fetch_assoc()){
    $labels[] = $row['month'];
    $salary_data[] = (float)$row['total_salary'];
}

// Акыркы 5 сатуу жазуулар
$recent_sales = [];
$recent_res = $conn->query("
    SELECT s.id, e.full_name, s.amount, s.month, s.sale_date, s.status, s.created_at
    FROM salaries s
    JOIN employees e ON s.employee_id = e.user_id
    ORDER BY s.created_at DESC
    LIMIT 5
");
while($row = $recent_res->fetch_assoc()){
    $recent_sales[] = $row;
}
?>
<?php include("header.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
.dashboard-panel{ display:flex; gap:15px; overflow-x:auto; margin-bottom:20px; flex-wrap:wrap; }
.dashboard-card{ min-width:180px; padding:15px; text-align:center; background:#fff; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.1); transition:0.3s; }
.dashboard-card:hover{ transform:translateY(-5px); box-shadow:0 4px 15px rgba(0,0,0,0.2); }
.stats-card{ padding:15px; text-align:center; background:#fff; margin-bottom:15px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
.chart-container { background:#fff; padding:20px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.1); }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
<h2>💼 Айлык менеджери</h2>
<a href="../index.php" class="btn btn-outline-secondary">← Башкы бет</a>
</div>

    <div class="dashboard-panel">
        <div class="dashboard-card card shadow-sm">
            <h5>⏱️ Рабочее время</h5>
            <a href="employees_hours.php" class="btn btn-info btn-sm">Открыть</a>
        </div>
        <div class="dashboard-card card shadow-sm">
            <h5>💵 Айлыктар тизмеси</h5>
            <a href="salaries_list.php" class="btn btn-primary btn-sm">Ачуу</a>
            <a href="salaries_archive.php" class="btn btn-secondary btn-sm">📦 Архив</a>
        </div>
        <div class="dashboard-card card shadow-sm">
            <h5>➕ Айлык кошуу</h5>
            <a href="add_salary.php" class="btn btn-success btn-sm">Кошуу</a>
        </div>
        <div class="dashboard-card card shadow-sm">
            <h5>📁 Отчеттор</h5>
            <a href="salary_reports.php" class="btn btn-warning btn-sm">Карап чыгуу</a>
        </div>
        <div class="dashboard-card card shadow-sm">
            <h5>🚪 Чыгуу</h5>
            <a href="../logout.php" class="btn btn-danger btn-sm">Чыгуу</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 mb-2">
            <div class="stats-card card text-center" style="background:#d4edda;">
                <h6>Жалпы кызматкерлер</h6>
                <p class="display-6"><?= $emp_row['total'] ?></p>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="stats-card card text-center" style="background:#d4edda;">
                <h6>Орточо айлык</h6>
                <p class="display-6"><?= round($avg_row['avg_salary'],2) ?> $</p>
            </div>
        </div>
    </div>

    <div class="chart-container mb-4">
        <h6>Айлык динамикасы</h6>
        <canvas id="salaryChart" height="80"></canvas>
    </div>

    <div class="card p-3 mb-4">
        <h5>Акыркы 5 айлык жазуу</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Кызматкер</th>
                        <th>Сумма</th>
                        <th>Ай</th>
                        <th>Төлөм күнү</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $months = ['','Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
                    foreach($recent_sales as $sale): 
                        $m = intval($sale['month']);
                        if($m < 1 || $m > 12){
                            if(!empty($sale['created_at'])){
                                $m = intval(date('n', strtotime($sale['created_at'])));
                            }
                        }
                        $month_name = ($m >= 1 && $m <= 12) ? $months[$m] : '-';
                    ?>
                        <tr>
                            <td><?= $sale['id'] ?></td>
                            <td><?= htmlspecialchars($sale['full_name']) ?></td>
                            <td><?= number_format($sale['amount'],2) ?> $</td>
                            <td><?= $month_name ?></td>
                            <td><?= htmlspecialchars($sale['sale_date']) ?></td>
                            <td><?= htmlspecialchars($sale['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('salaryChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'Жалпы айлык',
            data: <?= json_encode($salary_data) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 2,
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive:true,
        plugins:{ legend:{ display:true } },
        scales:{ y:{ beginAtZero:true } }
    }
});
</script>

<?php include("footer.php"); ?>
