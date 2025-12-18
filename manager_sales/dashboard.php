<?php
session_start();
include("../config/db.php");

// Текшерүү: гана Sales Manager кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); 
    exit;
}

// Жалпы сатуу жана суммалар (status='Completed')
$sales_res = $conn->query("SELECT COUNT(*) AS total_sales, SUM(amount) AS total_amount FROM sales WHERE status='Completed'");
$sales_row = $sales_res ? $sales_res->fetch_assoc() : ['total_sales'=>0, 'total_amount'=>0];

// Айлык боюнча сатуу (status='Completed')
$monthly_sales = [];
$month_labels = [];
$month_res = $conn->query("SELECT MONTH(sale_date) AS month, SUM(amount) AS total 
                           FROM sales 
                           WHERE status='Completed' 
                           GROUP BY MONTH(sale_date) 
                           ORDER BY MONTH(sale_date) ASC");
while($row = $month_res->fetch_assoc()){
    $month_labels[] = $row['month'];
    $monthly_sales[] = (float)$row['total'];
}

// Акыркы сатуу жазуулар
$recent_sales = [];
$recent_res = $conn->query("SELECT s.id, u.fullname, s.client, s.amount, s.sale_date, s.status 
                            FROM sales s 
                            JOIN users u ON s.employee_id=u.id 
                            ORDER BY s.id DESC LIMIT 5");
while($row = $recent_res->fetch_assoc()){
    $recent_sales[] = $row;
}
?>
<?php include("header.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="text-success">📊 Сатуу менеджери</h2>
    <a href="../index.php" class="btn btn-back">← Башкы бет</a>
</div>

<!-- Статистика карточкалар -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="dashboard-stat">
            <h6>Жалпы сатуу саны</h6>
            <p class="display-6"><?= $sales_row['total_sales'] ?? 0 ?></p>
        </div>
    </div>
    <div class="col-md-6">
        <div class="dashboard-stat">
            <h6>Жалпы сатуу суммасы</h6>
            <p class="display-6"><?= number_format($sales_row['total_amount'] ?? 0,2) ?> ₺</p>
        </div>
    </div>
</div>

<!-- Тез баскычтар -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="sales-card text-center">
            <h5 class="mb-3">📋 Бардык сатуу</h5>
            <a href="sales_list.php" class="btn btn-sales-primary w-100">Карап чыгуу</a>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="sales-card text-center">
            <h5 class="mb-3">➕ Жаңы сатуу</h5>
            <a href="sales_add.php" class="btn btn-sales-primary w-100">Кошуу</a>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="sales-card text-center">
            <h5 class="mb-3">📄 Келишимдер</h5>
            <a href="contracts.php" class="btn btn-sales-primary w-100">Ачуу</a>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="sales-card text-center">
            <h5 class="mb-3">🗄️ Архив</h5>
            <a href="archive_sales.php" class="btn btn-sales-primary w-100">Ачуу</a>
        </div>
    </div>
</div>

<!-- График: Айлык сатуу -->
<div class="chart-container mb-4">
    <h6>📈 Айлык сатуу динамикасы</h6>
    <div style="position:relative; height:350px;">
        <canvas id="monthlySalesChart"></canvas>
    </div>
</div>

<!-- Акыркы сатуу жазуулар -->
<div class="sales-card mb-4">
    <h5 class="mb-3">🕒 Акыркы сатуу жазуулар</h5>
    <div class="table-responsive">
        <table class="table sales-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Кызматкер</th>
                    <th>Клиент</th>
                    <th>Сумма</th>
                    <th>Сатуунун күнү</th>
                    <th>Статус</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($recent_sales as $sale): ?>
                    <tr>
                        <td><?= $sale['id'] ?></td>
                        <td><?= htmlspecialchars($sale['fullname']) ?></td>
                        <td><?= htmlspecialchars($sale['client']) ?></td>
                        <td><strong><?= number_format($sale['amount'],2) ?> ₺</strong></td>
                        <td><?= htmlspecialchars($sale['sale_date']) ?></td>
                        <td>
                            <?php if($sale['status'] == 'Completed'): ?>
                                <span class="badge badge-completed">✓ Completed</span>
                            <?php elseif($sale['status'] == 'Pending'): ?>
                                <span class="badge badge-pending">⏳ Pending</span>
                            <?php else: ?>
                                <span class="badge badge-cancelled">✗ Cancelled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const ctx = document.getElementById('monthlySalesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($month_labels) ?>,
        datasets: [{
            label: 'Сатуу суммасы (₺)',
            data: <?= json_encode($monthly_sales) ?>,
            backgroundColor: 'rgba(76, 175, 80, 0.7)',
            borderColor: 'rgba(46, 125, 50, 1)',
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: { 
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
            legend: { 
                display: true,
                labels: {
                    font: { size: 14, weight: 'bold' }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: { font: { size: 12 } }
            },
            x: {
                grid: { display: false },
                ticks: { font: { size: 12 } }
            }
        }
    }
});
</script>

<?php include("footer.php"); ?>
