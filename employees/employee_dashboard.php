<?php
session_start();
include(__DIR__ . "/../config/db.php"); // $conn MySQLi объект
// Employee гана кире алат
$role = $_SESSION['user']['role'] ?? $_SESSION['role'] ?? null;
if(!$role || $role !== 'employee'){
    header("Location: ../employee_login.php");
    exit;
}

// Session'ден кызматкер ID, fullname алуу
$sessionUserId = $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? null;
$fullname = $_SESSION['user']['fullname'] ?? $_SESSION['full_name'] ?? $_SESSION['fullname'] ?? 'Employee';

// helper: get employees.id by users.id
function fetchEmployeeId($conn, $userId){
    if(!$userId) return null;
    $q = $conn->prepare("SELECT id FROM employees WHERE user_id=? LIMIT 1");
    if(!$q) return null;
    $q->bind_param("i", $userId);
    $q->execute();
    $r = $q->get_result();
    $row = $r->fetch_assoc();
    return $row['id'] ?? null;
}

// -------------------------
// Бүгүнкү күндүн attendance маалыматтары
$today = date('Y-m-d');

// detect which column attendance uses for user reference
$userCol = null;
$cols = [];
$colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance'");
if($colsRes){
    while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
    foreach(['user_id','user','employee_id','userid'] as $c){
        if(in_array($c, $cols)) { $userCol = $c; break; }
    }
}
if(!$userCol) $userCol = 'user_id'; // fallback

// detect date-like column; prefer 'date', else 'attendance_date','created_at','clock_in'
$dateCol = null;
foreach(['date','attendance_date','created_at','clock_in'] as $d){
    if(in_array($d, $cols)) { $dateCol = $d; break; }
}

// detect in/out column names (clock_in/clock_out or check_in/check_out)
$inCol = null; $outCol = null;
foreach(['clock_in','check_in','checkin'] as $c){ if(in_array($c,$cols)){ $inCol=$c; break; } }
foreach(['clock_out','check_out','checkout'] as $c){ if(in_array($c,$cols)){ $outCol=$c; break; } }

$bindId = $sessionUserId; // default bind id for queries
// if attendance uses employees.id, try to resolve it
if(isset($userCol) && $userCol === 'employee_id'){
    $resolved = fetchEmployeeId($conn, $sessionUserId);
    if($resolved) $bindId = $resolved; else $bindId = 0; // 0 will match nothing
}

// Build query depending on what we found
$dateIsDatetime = ($dateCol === $inCol || $dateCol === $outCol || $dateCol === 'clock_in');
if($dateIsDatetime && $dateCol){
    $sql = "SELECT * FROM attendance WHERE `".$userCol."`=? AND DATE(`".$dateCol."`)=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $bindId, $today);
} elseif($dateCol){
    $sql = "SELECT * FROM attendance WHERE `".$userCol."`=? AND `".$dateCol."`=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $bindId, $today);
} else {
    // no date-like column — fetch latest attendance row for user
    $sql = "SELECT * FROM attendance WHERE `".$userCol."`=? ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bindId);
}
$stmt->execute();
$result = $stmt->get_result();
$att = $result->fetch_assoc();

// normalize attendance in/out values
$attIn = null; $attOut = null;
if($att){
    if($inCol && isset($att[$inCol])) $attIn = $att[$inCol];
    elseif(isset($att['check_in'])) $attIn = $att['check_in'];
    elseif(isset($att['clock_in'])) $attIn = $att['clock_in'];

    if($outCol && isset($att[$outCol])) $attOut = $att[$outCol];
    elseif(isset($att['check_out'])) $attOut = $att['check_out'];
    elseif(isset($att['clock_out'])) $attOut = $att['clock_out'];
}

// Check if attOut is effectively empty (null, empty string, or whitespace)
// More strict: '0000-00-00' and '0000-00-00 00:00:00' are considered "not set"
$hasClockedOut = !empty(trim((string)$attOut)) 
    && trim((string)$attOut) !== '0'
    && trim((string)$attOut) !== 'NULL'
    && strpos((string)$attOut, '0000') === false;

// Айлык эсептөө
$month = date('Y-m');

// Monthly hours: compute from check_in/check_out
// ВАЖНО: используем правильный bindId для подсчета месячных часов
$monthBindId = $bindId; // используем тот же ID, что и для сегодняшней записи

$total_hours = 0;
if($inCol && $outCol){
    // Считаем часы (работает с clock_in/clock_out и check_in/check_out)
    $sql2 = "SELECT SUM(TIMESTAMPDIFF(MINUTE, `".$inCol."`, COALESCE(`".$outCol."`, NOW()))/60) as hours 
             FROM attendance 
             WHERE `".$userCol."`=? AND DATE_FORMAT(`".$inCol."`,'%Y-%m')=?";
    $stmt = $conn->prepare($sql2);
    if($stmt){
        $stmt->bind_param("is", $monthBindId, $month);
        $stmt->execute();
        $res1 = $stmt->get_result();
        $row1 = $res1->fetch_assoc();
        $total_hours = floatval($row1['hours'] ?? 0);
    }
}

$sessionUserId = $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? null;
// Сааттык ставка: prefer users.salary_hour, otherwise employees.* salary-like columns
$rate = 0;
$stmt = $conn->prepare("SELECT salary_hour FROM users WHERE id=?");
$stmt->bind_param("i", $sessionUserId);
$stmt->execute();
$res2 = $stmt->get_result();
$row2 = $res2->fetch_assoc();
$rate = $row2['salary_hour'] ?? 0;
if(!$rate){
    $salCols = ['salary_hour','hourly_rate','salary','rate','wage','pay_rate'];
    $empColsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='employees'");
    $empCols = [];
    if($empColsRes){ while($r=$empColsRes->fetch_assoc()) $empCols[]=$r['COLUMN_NAME']; }
    $pick = null; foreach($salCols as $c){ if(in_array($c,$empCols)){ $pick=$c; break; } }
    if($pick){
        // First try by employees.user_id
        $qs = $conn->prepare("SELECT `".$pick."` as rate FROM employees WHERE user_id=? LIMIT 1");
        if($qs){
            $qs->bind_param("i", $sessionUserId);
            $qs->execute();
            $qr = $qs->get_result()->fetch_assoc();
            if(isset($qr['rate']) && $qr['rate']>0) $rate = (float)$qr['rate'];
        }
        // Fallback: resolve employee id and fetch by id
        if(!$rate){
            $qe = $conn->prepare("SELECT id FROM employees WHERE user_id=? LIMIT 1");
            if($qe){
                $qe->bind_param("i", $sessionUserId);
                $qe->execute();
                $er = $qe->get_result()->fetch_assoc();
                $empId = $er['id'] ?? null;
                if($empId){
                    $q2 = $conn->prepare("SELECT `".$pick."` as rate FROM employees WHERE id=? LIMIT 1");
                    if($q2){
                        $q2->bind_param("i", $empId);
                        $q2->execute();
                        $r2 = $q2->get_result()->fetch_assoc();
                        if(isset($r2['rate']) && $r2['rate']>0) $rate = (float)$r2['rate'];
                    }
                }
            }
        }
    }
}

// Бонус/штраф
// Бонус/штраф — only run if `adjustments` table exists
$adj = 0;
$tblRes = $conn->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='adjustments' LIMIT 1");
if($tblRes && $tblRes->fetch_row()){
    $sqlAdj = "SELECT SUM(CASE WHEN type='bonus' THEN amount WHEN type='fine' THEN -amount ELSE 0 END) as adj FROM adjustments WHERE user_id=? AND DATE_FORMAT(created_at,'%Y-%m')=?";
    $stmt = $conn->prepare($sqlAdj);
    if($stmt){
        $stmt->bind_param("is", $sessionUserId, $month);
        $stmt->execute();
        $res3 = $stmt->get_result();
        $row3 = $res3->fetch_assoc();
        $adj = $row3['adj'] ?? 0;
    }
} else {
    $adj = 0; // adjustments table missing — assume no adjustments
}

// Акча эсептөө
$base_salary = $total_hours * $rate;
$total_salary = $base_salary + $adj;

// кызматкерлерди алуу (чат үчүн)
$employees = [];
$res = $conn->query("SELECT id, fullname FROM users WHERE role='employee_manager'");
while($row = $res->fetch_assoc()) $employees[] = $row;
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Employee Dashboard</title>
<link rel="stylesheet" href="design.css">
</head>
<body>

<!doctype html>
<html lang="ky">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Панель управления сотрудника</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="employee-body">

<?php include("header.php"); ?>

<div class="container py-4">
    <!-- Welcome Card -->
    <div class="card employee-card mb-4">
        <div class="card-header">
            <h4 class="mb-0">👤 Добро пожаловать, <?= htmlspecialchars($fullname) ?></h4>
        </div>
        <div class="card-body">
            <p class="mb-0">Вы вошли как сотрудник. Используйте меню выше для навигации.</p>
        </div>
    </div>

    <?php if(!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); 
    endif; 
    if(!empty($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            ✅ <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <script>
            // Auto-refresh page after 1 second to show updated status
            setTimeout(() => { location.reload(); }, 1000);
        </script>
        <?php unset($_SESSION['success']); 
    endif; ?>

    <!-- Attendance Section -->
    <div class="card employee-card mb-4">
        <div class="card-header">
            <h5 class="mb-0">⏱️ Учет времени</h5>
        </div>
        <div class="card-body">
            <?php if (!$att): ?>
                <p class="text-muted">Вы еще не отметили время прихода.</p>
                <form action="attendance_action.php" method="post">
                    <input type="hidden" name="action" value="clock_in">
                    <button type="submit" class="btn btn-success">⏰ Отметить приход</button>
                </form>
            <?php elseif ($attIn && !$hasClockedOut): ?>
                <div class="alert alert-info">
                    <strong>Приход:</strong> <?= htmlspecialchars($attIn) ?><br>
                    <em>Вы работаете...</em>
                </div>
                <form action="attendance_action.php" method="post">
                    <input type="hidden" name="action" value="clock_out">
                    <button type="submit" class="btn btn-warning">🏁 Отметить уход</button>
                </form>
            <?php else: ?>
                <div class="alert alert-success">
                    <strong>Приход:</strong> <?= htmlspecialchars($attIn) ?><br>
                    <strong>Уход:</strong> <?= htmlspecialchars($attOut) ?><br>
                    <em>День завершен</em>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Summary -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-label">Часов в месяц</div>
                <div class="stat-value"><?= round($total_hours, 1) ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-label">Почасовая ставка</div>
                <div class="stat-value"><?= number_format($rate, 2) ?> ₽</div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card employee-card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Базовая зарплата</h6>
                    <h4 class="text-employee-primary"><?= number_format($base_salary, 2) ?> ₽</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card employee-card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Корректировки</h6>
                    <h4 class="<?= ($adj >= 0) ? 'text-success' : 'text-danger' ?>"><?= number_format($adj, 2) ?> ₽</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card employee-card">
                <div class="card-body text-center">
                    <h6 class="text-muted fw-bold">Всего к выплате</h6>
                    <h4 class="text-employee-primary fw-bold"><?= number_format($total_salary, 2) ?> ₽</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Chat Section -->
    <div class="card employee-card">
        <div class="card-header">
            <h5 class="mb-0">💬 Чат</h5>
        </div>
        <div class="card-body">
            <div id="chatbox" style="border:1px solid #e7f1ff; height:250px; overflow-y:auto; padding:10px; background:#f8f9fa; border-radius:8px; margin-bottom:10px;"></div>
            <form id="chatfrm">
                <div class="input-group">
                    <input id="msg" type="text" class="form-control" placeholder="Введите сообщение..." autocomplete="off">
                    <select id="receiver_id" class="form-select" style="max-width: 250px;">
                        <option value="">📢 Компания (всем)</option>
                        <?php foreach($employees as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['fullname']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Отправить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

<script>
const senderId = <?= json_encode($_SESSION['user']['id']) ?>;

function tryRecoverJson(text){
    if(!text || typeof text !== 'string') return null;
    let s = text.replace(/^[\uFEFF\s]+/, '').trim();
    const firstIdx = Math.min(
        s.indexOf('{') === -1 ? Infinity : s.indexOf('{'),
        s.indexOf('[') === -1 ? Infinity : s.indexOf('[')
    );
    if(firstIdx === Infinity) return null;
    s = s.slice(firstIdx);
    s = s.replace(/,\s*([}\]])/g, '$1');
    return s;
}

async function loadChat() {
    let receiverId = document.getElementById('receiver_id').value;
    const url = 'chat_api.php' + (receiverId ? '?user=' + receiverId : '');
    try{
        const r = await fetch(url);
        const text = await r.text();
        let data = null;
        try{ data = JSON.parse(text); } catch(e){
            const cleaned = tryRecoverJson(text);
            if(cleaned) {
                try{ data = JSON.parse(cleaned); }
                catch(err){ data = null; }
            }
        }
        if(!Array.isArray(data)) return;
        document.getElementById('chatbox').innerHTML = data.map(m =>
            `<div class="mb-2"><strong style="color:#0056b3">${m.sender_name || m.fullname || m.user || 'User'}</strong><br><span>${m.message}</span><br><small class="text-muted">${m.created_at}</small></div>`
        ).join('');
        document.getElementById('chatbox').scrollTop = document.getElementById('chatbox').scrollHeight;
    }catch(err){
        console.error('Chat load error:', err);
    }
}

loadChat();
setInterval(loadChat, 3000);

document.getElementById('chatfrm').addEventListener('submit', async e => {
    e.preventDefault();
    let msg = document.getElementById('msg').value.trim();
    let receiver = document.getElementById('receiver_id').value || null;
    if (msg) {
        try{
            const payload = { message: msg, sender_id: senderId };
            if(receiver) payload.receiver_id = receiver;
            await fetch('chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
        }catch(err){
            console.error('Chat send error:', err);
        }
        document.getElementById('msg').value = '';
        loadChat();
    }
});
</script>

</body>
</html>
