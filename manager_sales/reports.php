<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php");
    exit;
}

// Айлык сатуу
$month_labels = [];
$month_totals = [];
$m_res = $conn->query("SELECT month, SUM(amount) AS total FROM salaries WHERE status='paid' GROUP BY month ORDER BY month");
while($row = $m_res->fetch_assoc()){
    $month_labels[] = $row['month'];
    $month_totals[] = (float)$row['total'];
}

// Жылдык сатуу
$year_labels = [];
$year_totals = [];
$y_res = $conn->query("SELECT year, SUM(amount) AS total FROM salaries WHERE status='paid' GROUP BY year ORDER BY year");
while($row = $y_res->fetch_assoc()){
    $year_labels[] = $row['year'];
    $year_totals[] = (float)$row['total'];
}

?>
<?php include("header.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">📈 Отчеттор</h3>
    <a href="dashboard.php" class="btn btn-back">← Артка</a>
</div>

<div class="chart-container mb-4">
    <h6>📊 Айлык сатуу динамикасы</h6>
    <div style="position:relative; height:350px;">
        <canvas id="monthlyChart"></canvas>
    </div>
</div>

<div class="chart-container mb-4">
    <h6>📆 Жылдык сатуу динамикасы</h6>
    <div style="position:relative; height:350px;">
        <canvas id="yearlyChart"></canvas>
    </div>
</div>

<script>
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($month_labels) ?>,
        datasets: [{
            label: 'Айлык сатуу суммасы (₺)',
            data: <?= json_encode($month_totals) ?>,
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
            legend: { display: true, labels: { font: { size: 14, weight: 'bold' }}}
        }
    }
});

new Chart(document.getElementById('yearlyChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($year_labels) ?>,
        datasets: [{
            label: 'Жылдык сатуу суммасы (₺)',
            data: <?= json_encode($year_totals) ?>,
            borderColor: '#4CAF50',
            backgroundColor: 'rgba(76, 175, 80, 0.1)',
            tension: 0.4,
            fill: true,
            borderWidth: 3
        }]
    },
    options: { 
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: true, labels: { font: { size: 14, weight: 'bold' }}}
        }
    }
});
</script>

<?php include("footer.php"); ?>
            data: <?= json_encode($year_totals) ?>,
            borderWidth: 3
        }]
    },
    options: { responsive: true }
});
</script>

</body>
</html>
