<?php
session_start();
include("../config/db.php");

// Роль текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php");
    exit;
}

// Фильтрлер
$filter_year = $_GET['year'] ?? date('Y');
$filter_month = $_GET['month'] ?? 'All';

// Айлар массиви
$month_names = [
    1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
    7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'
];

// Жалпы кызматкерлер
$emp_row = $conn->query("SELECT COUNT(*) as total FROM employees")->fetch_assoc();

// SQL базасын даярдоо
$sql = "SELECT * FROM salaries WHERE 1 ";
$sql .= " AND year=".$conn->real_escape_string($filter_year);
if($filter_month != 'All'){
    $sql .= " AND month=".$conn->real_escape_string($filter_month);
}
$sql .= " ORDER BY year ASC, month ASC";

$result = $conn->query($sql);
if(!$result){
    $month_data = [];
} else {
    $month_data = [];
    while($row = $result->fetch_assoc()){
        // derive month: prefer explicit `month` 1..12, else from created_at
        $m = intval($row['month']);
        if($m < 1 || $m > 12){
            if(!empty($row['created_at'])){
                $m = intval(date('n', strtotime($row['created_at'])));
            } else {
                continue; // skip rows without usable month
            }
        }
        if(!isset($month_data[$m])) $month_data[$m] = ['total'=>0, 'count'=>0];
        $month_data[$m]['total'] += floatval($row['amount']);
        $month_data[$m]['count'] += 1;
    }
}

// График үчүн маалыматтар

$chart_labels = [];
$chart_total = [];
$chart_avg = [];

// Айлык суммаларды ай боюнча топтоо — already built in loop above

// Графикке даярдоо
for($i=1;$i<=12;$i++){
    $chart_labels[] = $month_names[$i];
    if(isset($month_data[$i])){
        $chart_total[] = $month_data[$i]['total'];
        $chart_avg[] = $month_data[$i]['total'] / $month_data[$i]['count'];
    } else {
        $chart_total[] = 0;
        $chart_avg[] = 0;
    }
}
?>

<?php include("header.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="d-flex justify-content-between align-items-center mb-3">
<h3>📁 Айлык отчеттор</h3>
<div>
<a href="dashboard.php" class="btn btn-outline-secondary me-2">← Артка</a>
<a href="../logout.php" class="btn btn-danger">🚪 Чыгуу</a>
</div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
        <label>Жыл:</label>
        <input type="number" name="year" class="form-control" value="<?= htmlspecialchars($filter_year) ?>">
    </div>
    <div class="col-auto">
        <label>Ай:</label>
        <select name="month" class="form-control">
            <option value="All" <?= $filter_month=='All'?'selected':'' ?>>Бардыгы</option>
            <?php foreach($month_names as $num=>$name): ?>
                <option value="<?= $num ?>" <?= $filter_month==$num?'selected':'' ?>><?= $name ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto align-self-end">
        <button class="btn btn-primary">Фильтр</button>
    </div>
</form>

<!-- Таблица -->
<table class="table table-bordered">
<thead>
<tr>
<th>#</th>
<th>Кызматкер</th>
<th>Сумма ($)</th>
<th>Ай</th>
<th>Жыл</th>
<th>Статус</th>
</tr>
</thead>
<tbody>
<?php if($result && $result->num_rows>0){ $result->data_seek(0); $cnt=1; while($row = $result->fetch_assoc()): ?>
<tr>
<td><?= $cnt++ ?></td>
<td><?= htmlspecialchars($row['employee_name'] ?? $row['employee_id']) ?></td>
<td>$<?= number_format($row['amount'],2) ?></td>
<td>
<?php
    $m = intval($row['month']);
    if($m < 1 || $m > 12){
        if(!empty($row['created_at'])){ $m = intval(date('n', strtotime($row['created_at']))); }
    }
    echo htmlspecialchars($month_names[$m] ?? ($m ?: '—'));
?>
</td>
<td><?= $row['year'] ?></td>
<td><?= ucfirst($row['status']) ?></td>
</tr>
<?php endwhile; } else { ?>
<tr><td colspan="6" class="text-center">Маалымат табылган жок</td></tr>
<?php } ?>
</tbody>
</table>

<!-- Графиктер -->
<div class="card p-4 shadow-sm mb-4" style="background:#fff;">
<h5 class="mb-3">📊 Айлык график (Жалпы жана Орточо)</h5>
<div style="position:relative;height:400px;">
<canvas id="salaryChart"></canvas>
</div>
</div>

<script>
const ctx = document.getElementById('salaryChart').getContext('2d');
new Chart(ctx,{
    type:'bar',
    data:{
        labels: <?= json_encode($chart_labels) ?>,
        datasets:[
            {
                label:'Жалпы айлык ($)',
                data: <?= json_encode($chart_total) ?>,
                backgroundColor:'rgba(54,162,235,0.7)',
                borderColor:'rgba(54,162,235,1)',
                borderWidth:2
            },
            {
                label:'Орточо айлык ($)',
                data: <?= json_encode($chart_avg) ?>,
                backgroundColor:'rgba(255,99,132,0.7)',
                borderColor:'rgba(255,99,132,1)',
                borderWidth:2
            }
        ]
    },
    options:{ 
        responsive:true, 
        maintainAspectRatio:false,
        plugins:{ 
            legend:{ position:'top', labels:{font:{size:14}} },
            title:{ display:false }
        }, 
        scales:{ 
            y:{ 
                beginAtZero:true,
                ticks:{font:{size:12}},
                grid:{color:'rgba(0,0,0,0.05)'}
            },
            x:{
                ticks:{font:{size:11}},
                grid:{display:false}
            }
        }
    }
});
</script>

<?php include("footer.php"); ?>
