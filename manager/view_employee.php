<?php
session_start();
include(__DIR__ . "/../config/db.php"); // MySQLi connection $conn

// Employee Manager же HR/Admin гана кире алат
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','hr','admin'])){
    header("Location: ../index.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

// Employee маалыматын алуу
$stmt = $conn->prepare("SELECT e.*, u.username, u.role, u.salary_hour FROM employees e LEFT JOIN users u ON e.user_id=u.id WHERE e.id=?");
if(!$stmt) die("SQL Error: ".$conn->error);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
if(!$user) die("Employee not found!");

// Detect attendance table structure
$userCol = null;
$dateCol = null;
$cols = [];
$colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance'");
if($colsRes){
    while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
    foreach(['employee_id','user_id','user','userid'] as $c){
        if(in_array($c, $cols)) { $userCol = $c; break; }
    }
    foreach(['date','attendance_date','created_at','clock_in'] as $d){
        if(in_array($d, $cols)) { $dateCol = $d; break; }
    }
}
if(!$userCol) $userCol = 'employee_id'; // fallback
// Fallback for date column: prefer id if no datetime-like column
if(!$dateCol){
    if(in_array('id', $cols)) $dateCol = 'id';
    else $dateCol = $cols[0] ?? null;
}
// Bind id: if attendance uses user_id/user, bind employee's user_id; else use employee id
$attBindId = $id;
if(in_array($userCol, ['user_id','user','userid']) && isset($user['user_id'])){
    $attBindId = (int)$user['user_id'];
}

// Attendance маалыматтары
$orderSql = $dateCol ? " ORDER BY `".$dateCol."` DESC" : "";
$stmt = $conn->prepare("SELECT * FROM attendance WHERE `".$userCol."`=?" . $orderSql . " LIMIT 100");
$stmt->bind_param("i", $attBindId);
$stmt->execute();
$res = $stmt->get_result();
$attrows = [];
while($row = $res->fetch_assoc()) $attrows[] = $row;

// Detect adjustments table structure
$adjUserCol = null;
$adjDateCol = null;
$adjCols = [];
$adjColsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='adjustments'");
if($adjColsRes){
    while($r = $adjColsRes->fetch_assoc()) $adjCols[] = $r['COLUMN_NAME'];
    foreach(['employee_id','user_id','id'] as $c){
        if(in_array($c, $adjCols)) { $adjUserCol = $c; break; }
    }
    foreach(['created_at','date','adjustment_date'] as $d){
        if(in_array($d, $adjCols)) { $adjDateCol = $d; break; }
    }
}
if(!$adjUserCol) $adjUserCol = 'employee_id'; // fallback
if(!$adjDateCol) $adjDateCol = 'id'; // fallback to id if no date column

// Adjustments маалыматтары
$adjOrderBy = $adjDateCol !== 'id' ? "`".$adjDateCol."`" : "id";
$adjBindId = $id;
if(in_array($adjUserCol, ['user_id','user','userid']) && isset($user['user_id'])){
    $adjBindId = (int)$user['user_id'];
}
$stmt = $conn->prepare("SELECT * FROM adjustments WHERE `".$adjUserCol."`=? ORDER BY ".$adjOrderBy." DESC");
$stmt->bind_param("i", $adjBindId);
$stmt->execute();
$res = $stmt->get_result();
$adjrows = [];
while($row = $res->fetch_assoc()) $adjrows[] = $row;

// Айлык эсептөө
$month = date('Y-m');

// 1) Жалпы сааттар — пробуем через user_id и employee_id, а также через total_hours или clock_in/out
function sumHoursForCol($conn, $colName, $dateCol, $cols, $attBindId, $month){
    $hoursCol = null;
    foreach(['total_hours','hours','worked_hours','duration'] as $hc){ if(in_array($hc, $cols)) { $hoursCol = $hc; break; } }

    $hours = 0;
    if($hoursCol){
        $dateExpr = $dateCol ? "DATE_FORMAT(`{$dateCol}`,'%Y-%m')=?" : "1=1";
        $stmt = $conn->prepare("SELECT SUM(`{$hoursCol}`) as hours FROM attendance WHERE `{$colName}`=? AND " . $dateExpr);
        if($dateCol){ $stmt->bind_param("is", $attBindId, $month); } else { $stmt->bind_param("i", $attBindId); }
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $hours = $row['hours'] ?? 0;
    }

    if(!$hours){
        $inCol = null; $outCol = null;
        foreach(['clock_in','check_in','checkin'] as $c){ if(in_array($c,$cols)){ $inCol=$c; break; } }
        foreach(['clock_out','check_out','checkout'] as $c){ if(in_array($c,$cols)){ $outCol=$c; break; } }

        if($inCol && $outCol){
            $targetDate = ($dateCol === $inCol || !$dateCol) ? $inCol : $dateCol;
            $sql2 = "SELECT SUM(TIMESTAMPDIFF(MINUTE, `{$inCol}`, COALESCE(`{$outCol}`, NOW()))/60) as hours FROM attendance WHERE `{$colName}`=? AND DATE_FORMAT(`{$targetDate}`,'%Y-%m')=?";
            $stmt = $conn->prepare($sql2);
            $stmt->bind_param("is", $attBindId, $month);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $hours = $row['hours'] ?? 0;
        } elseif($inCol){
            $targetDate = ($dateCol === $inCol || !$dateCol) ? $inCol : $dateCol;
            $sql2 = "SELECT SUM(TIMESTAMPDIFF(MINUTE, `{$inCol}`, NOW())/60) as hours FROM attendance WHERE `{$colName}`=? AND DATE_FORMAT(`{$targetDate}`,'%Y-%m')=?";
            $stmt = $conn->prepare($sql2);
            $stmt->bind_param("is", $attBindId, $month);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $hours = $row['hours'] ?? 0;
        }
    }

    return floatval($hours);
}

$hours = 0;
// сначала пробуем user_id, потом employee_id (чтобы покрыть обе схемы)
if(in_array('user_id', $cols) && isset($user['user_id'])){
    $hours = sumHoursForCol($conn, 'user_id', $dateCol, $cols, (int)$user['user_id'], $month);
}
if(!$hours && in_array('employee_id', $cols)){
    $hours = sumHoursForCol($conn, 'employee_id', $dateCol, $cols, $id, $month);
}

// 2) Сааттык ставка: prefer users.salary_hour then employee salary-like columns
$rate = $user['salary_hour'] ?? 0;
if(!$rate){
    $empSalaryCols = ['salary_hour','hourly_rate','salary','rate','wage','pay_rate'];
    foreach($empSalaryCols as $c){
        if(isset($user[$c]) && $user[$c]>0){ $rate = $user[$c]; break; }
    }
}

// 3) Adjustments
$adjDateFilter = $adjDateCol !== 'id' ? "DATE_FORMAT(`".$adjDateCol."`,'%Y-%m')=?" : "1=1";
if($adjDateCol !== 'id'){
    $stmt = $conn->prepare("
        SELECT SUM(
            CASE 
                WHEN type='bonus' THEN amount
                WHEN type='fine' THEN -amount
                WHEN type='dayoff' THEN -amount
                ELSE 0
            END
        ) as adj_sum
        FROM adjustments
        WHERE `".$adjUserCol."`=? AND ".$adjDateFilter."
    ");
    $stmt->bind_param("is", $adjBindId, $month);
} else {
    $stmt = $conn->prepare("
        SELECT SUM(
            CASE 
                WHEN type='bonus' THEN amount
                WHEN type='fine' THEN -amount
                WHEN type='dayoff' THEN -amount
                ELSE 0
            END
        ) as adj_sum
        FROM adjustments
        WHERE `".$adjUserCol."`=?
    ");
    $stmt->bind_param("i", $adjBindId);
}
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$adj_sum = $row['adj_sum'] ?? 0;

// 4) Жалпы айлык
$base_salary = $hours * $rate;
$total_salary = $base_salary + $adj_sum;
?>
<!doctype html>
<html lang="ky">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $name = $user['fullname'] ?? $user['full_name'] ?? ''; ?>
    <title><?= htmlspecialchars($name) ?> - HRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="manager-body">

<?php include("header.php"); ?>

<div class="container py-4">
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">👤 <?= htmlspecialchars($name) ?></h3>
        <a href="employees.php" class="btn btn-back">← Сотрудники</a>
    </div>

    <!-- Employee Info -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card manager-card">
                <div class="card-header">
                    <h5 class="mb-0">📋 Информация</h5>
                </div>
                <div class="card-body">
                    <p><strong>Имя пользователя:</strong> <?= htmlspecialchars($user['username'] ?? '–') ?></p>
                    <p><strong>Должность:</strong> <?= htmlspecialchars($user['position'] ?? '–') ?></p>
                </div>
            </div>
        </div>

        <!-- Monthly Salary -->
        <div class="col-md-6">
            <div class="card manager-card">
                <div class="card-header">
                    <h5 class="mb-0">💰 Зарплата за <?= date('F Y', strtotime($month)) ?></h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <p class="text-muted">Часов</p>
                            <h4><?= $hours ?></h4>
                        </div>
                        <div class="col-6">
                            <p class="text-muted">Ставка</p>
                            <h4><?= number_format($rate, 2) ?></h4>
                        </div>
                    </div>
                    <hr>
                    <p><strong>Базовая:</strong> <?= number_format($base_salary, 2) ?> ₽</p>
                    <p><strong>Корректировки:</strong> <?= number_format($adj_sum, 2) ?> ₽</p>
                    <h5 class="text-manager-primary"><strong>Итого:</strong> <?= number_format($total_salary, 2) ?> ₽</h5>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance -->
    <div class="card manager-card mb-4">
        <div class="card-header">
            <h5 class="mb-0">⏱️ Посещаемость (последние 100 записей)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Дата</th>
                            <th>Приход</th>
                            <th>Уход</th>
                            <th>Часов</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(!empty($attrows)):
                        foreach($attrows as $a): ?>
                            <tr>
                                <td><?= htmlspecialchars($a['date'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($a['clock_in'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($a['clock_out'] ?? '–') ?></td>
                                <td><strong><?= htmlspecialchars($a['total_hours'] ?? '0') ?></strong></td>
                            </tr>
                        <?php endforeach;
                    else: ?>
                        <tr><td colspan="4" class="text-center text-muted">Нет записей</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Adjustments -->
    <div class="row">
        <div class="col-md-6">
            <div class="card manager-card">
                <div class="card-header">
                    <h5 class="mb-0">📊 Корректировки</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Дата</th>
                                    <th>Тип</th>
                                    <th>Сумма</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if(!empty($adjrows)):
                                foreach($adjrows as $a): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($a['created_at'] ?? '–') ?></td>
                                        <td>
                                            <?php
                                            $types = [
                                                'bonus' => '<span class="badge bg-success">Бонус</span>',
                                                'fine' => '<span class="badge bg-danger">Штраф</span>',
                                                'dayoff' => '<span class="badge bg-warning">Выходной</span>'
                                            ];
                                            echo $types[$a['type']] ?? htmlspecialchars($a['type']);
                                            ?>
                                        </td>
                                        <td><strong><?= number_format($a['amount'] ?? 0, 2) ?></strong></td>
                                    </tr>
                                <?php endforeach;
                            else: ?>
                                <tr><td colspan="3" class="text-center text-muted">Нет записей</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Adjustment Form -->
        <div class="col-md-6">
            <div class="card manager-card">
                <div class="card-header">
                    <h5 class="mb-0">➕ Добавить корректировку</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="add_adjustment.php">
                        <input type="hidden" name="user_id" value="<?= $id ?>">
                        
                        <div class="mb-3">
                            <label for="type" class="form-label">Тип</label>
                            <select id="type" name="type" class="form-select" required>
                                <option value="bonus">💰 Бонус</option>
                                <option value="fine">⚠️ Штраф</option>
                                <option value="dayoff">🏖️ Выходной</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="amount" class="form-label">Сумма</label>
                            <input type="number" id="amount" name="amount" class="form-control" step="0.01" required>
                        </div>

                        <div class="mb-3">
                            <label for="note" class="form-label">Примечание</label>
                            <textarea id="note" name="note" class="form-control" rows="2"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">💾 Сохранить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Report Table -->
    <div class="card manager-card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">📈 Сводный отчет за <?= date('F Y', strtotime($month)) ?></h5>
            <button class="btn btn-sm btn-outline-light" onclick="window.print()">🖨️ Печать</button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Показатель</th>
                            <th class="text-end">Значение</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>👤 Сотрудник</strong></td>
                            <td class="text-end"><?= htmlspecialchars($name) ?></td>
                        </tr>
                        <tr>
                            <td><strong>📅 Период</strong></td>
                            <td class="text-end"><?= date('F Y', strtotime($month)) ?></td>
                        </tr>
                        <tr>
                            <td><strong>⏱️ Отработано часов</strong></td>
                            <td class="text-end"><?= number_format($hours, 2) ?> ч</td>
                        </tr>
                        <tr>
                            <td><strong>💵 Почасовая ставка</strong></td>
                            <td class="text-end"><?= number_format($rate, 2) ?> ₽</td>
                        </tr>
                        <tr class="table-light">
                            <td><strong>💰 Базовая зарплата</strong></td>
                            <td class="text-end"><strong><?= number_format($base_salary, 2) ?> ₽</strong></td>
                        </tr>
                        <tr>
                            <td>
                                <strong>📊 Корректировки</strong>
                                <ul class="list-unstyled mb-0 mt-2 small">
                                    <?php if(!empty($adjrows)): 
                                        $bonuses = 0; $fines = 0; $dayoffs = 0;
                                        foreach($adjrows as $adj){
                                            $amt = floatval($adj['amount'] ?? 0);
                                            if($adj['type'] === 'bonus') $bonuses += $amt;
                                            elseif($adj['type'] === 'fine') $fines += $amt;
                                            elseif($adj['type'] === 'dayoff') $dayoffs += $amt;
                                        }
                                    ?>
                                        <li>✅ Бонусы: +<?= number_format($bonuses, 2) ?> ₽</li>
                                        <li>⚠️ Штрафы: -<?= number_format($fines, 2) ?> ₽</li>
                                        <li>🏖️ Выходные: -<?= number_format($dayoffs, 2) ?> ₽</li>
                                    <?php else: ?>
                                        <li class="text-muted">Нет записей</li>
                                    <?php endif; ?>
                                </ul>
                            </td>
                            <td class="text-end align-middle">
                                <strong class="<?= $adj_sum >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= $adj_sum >= 0 ? '+' : '' ?><?= number_format($adj_sum, 2) ?> ₽
                                </strong>
                            </td>
                        </tr>
                        <tr class="table-success">
                            <td><strong>💎 ИТОГО К ВЫПЛАТЕ</strong></td>
                            <td class="text-end">
                                <h4 class="mb-0 text-success"><?= number_format($total_salary, 2) ?> ₽</h4>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="row mt-3">
                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">Записей посещаемости</small>
                            <h5 class="mb-0 text-primary"><?= count($attrows) ?></h5>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">Корректировок</small>
                            <h5 class="mb-0 text-info"><?= count($adjrows) ?></h5>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">Средний час/день</small>
                            <h5 class="mb-0 text-secondary"><?= $hours > 0 ? number_format($hours / max(1, count($attrows)), 1) : '0' ?> ч</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

</body>
</html>
