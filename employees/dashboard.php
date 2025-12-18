<?php
session_start();
include(__DIR__ . "/../config/db.php"); // $conn MySQLi объект

// Employee гана кире алат
$role = $_SESSION['user']['role'] ?? $_SESSION['role'] ?? null;
if(!$role || $role !== 'employee'){
    header("Location: ../index.php");
    exit;
}

$sessionUserId = $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? null;
$fullname = $_SESSION['user']['fullname'] ?? $_SESSION['full_name'] ?? $_SESSION['fullname'] ?? 'Employee';

function fetchEmployeeId($conn, $userId){
    if(!$userId) return null;
    $q = $conn->prepare("SELECT id FROM employees WHERE user_id=? LIMIT 1");
    if(!$q) return null;
    $q->bind_param("i", $userId);
    $q->execute();
    $res = $q->get_result();
    $r = $res->fetch_assoc();
    return $r['id'] ?? null;
}

// bind id for attendance queries (employees.id when attendance.employee_id exists)
$bindId = $sessionUserId;
if(isset($userCol) && $userCol === 'employee_id'){
    $resolved = fetchEmployeeId($conn, $sessionUserId);
    if($resolved) $bindId = (int)$resolved; else $bindId = 0;
}

// -------------------------
// Бүгүнкү күндүн attendance маалыматтары
$today = date('Y-m-d');
$userCol = null;
$cols = [];
$colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance'");
if($colsRes){
    while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
    foreach(['user_id','user','employee_id','userid'] as $c){
        if(in_array($c, $cols)) { $userCol = $c; break; }
    }
}
if(!$userCol) $userCol = 'user_id';

// detect date-like column
$dateCol = null;
foreach(['date','attendance_date','created_at','clock_in','check_in'] as $d){
    if(in_array($d, $cols)) { $dateCol = $d; break; }
}

// detect in/out column names
$inCol = null; $outCol = null;
foreach(['clock_in','check_in','checkin'] as $c){ if(in_array($c,$cols)){ $inCol=$c; break; } }
foreach(['clock_out','check_out','checkout'] as $c){ if(in_array($c,$cols)){ $outCol=$c; break; } }

$dateIsDatetime = ($dateCol === $inCol || $dateCol === $outCol || $dateCol === 'clock_in' || $dateCol === 'check_in');
if($dateIsDatetime && $dateCol){
    $sql = "SELECT * FROM attendance WHERE `".$userCol."`=? AND DATE(`".$dateCol."`)=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $bindId, $today);
} elseif($dateCol){
    $sql = "SELECT * FROM attendance WHERE `".$userCol."`=? AND `".$dateCol."`=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $bindId, $today);
} else {
    $sql = "SELECT * FROM attendance WHERE `".$userCol."`=? ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bindId);
}
$stmt->execute();
$result = $stmt->get_result();
$att = $result->fetch_assoc();

// Айлык эсептөө
$month = date('Y-m');
$month = date('Y-m');

// Monthly hours: handle missing total_hours
$hasTotal = in_array('total_hours', $cols);
$hasClockIn = ($inCol !== null);
$hasClockOut = ($outCol !== null);

if($hasTotal){
    $sql2 = "SELECT SUM(total_hours) as hours FROM attendance WHERE `".$userCol."`=? AND DATE_FORMAT(`".($dateCol?:'date')."`,'%Y-%m')=?";
    $stmt = $conn->prepare($sql2);
    $stmt->bind_param("is", $bindId, $month);
} elseif($hasClockIn && $hasClockOut){
    $targetDate = ($dateCol === $inCol || !$dateCol) ? $inCol : $dateCol;
    $sql2 = "SELECT SUM(TIMESTAMPDIFF(MINUTE, `".$inCol."`, COALESCE(`".$outCol."`, NOW()))/60) as hours FROM attendance WHERE `".$userCol."`=? AND DATE_FORMAT(`".$targetDate."`,'%Y-%m')=?";
    $stmt = $conn->prepare($sql2);
    $stmt->bind_param("is", $bindId, $month);
} elseif($hasClockIn){
    $targetDate = ($dateCol === $inCol || !$dateCol) ? $inCol : $dateCol;
    $sql2 = "SELECT SUM(TIMESTAMPDIFF(MINUTE, `".$inCol."`, NOW())/60) as hours FROM attendance WHERE `".$userCol."`=? AND DATE_FORMAT(`".$targetDate."`,'%Y-%m')=?";
    $stmt = $conn->prepare($sql2);
    $stmt->bind_param("is", $bindId, $month);
} else {
    $total_hours = 0;
    goto SKIP_H;
}
$stmt->execute();
$res1 = $stmt->get_result();
$row1 = $res1->fetch_assoc();
$total_hours = $row1['hours'] ?? 0;
SKIP_H:;

// Сааттык ставка: users first, then employees fallbacks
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
        $qs = $conn->prepare("SELECT `".$pick."` as rate FROM employees WHERE user_id=? LIMIT 1");
        if($qs){
            $qs->bind_param("i", $sessionUserId);
            $qs->execute();
            $qr = $qs->get_result()->fetch_assoc();
            if(isset($qr['rate']) && $qr['rate']>0) $rate = (float)$qr['rate'];
        }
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
        if(!$rate){
            $name = $_SESSION['user']['fullname'] ?? $_SESSION['full_name'] ?? $_SESSION['fullname'] ?? null;
            if($name){
                $q3 = $conn->prepare("SELECT `".$pick."` as rate FROM employees WHERE (fullname=? OR full_name=?) ORDER BY id DESC LIMIT 1");
                if($q3){
                    $q3->bind_param("ss", $name, $name);
                    $q3->execute();
                    $r3 = $q3->get_result()->fetch_assoc();
                    if(isset($r3['rate']) && $r3['rate']>0) $rate = (float)$r3['rate'];
                }
            }
        }
    }
}

// Бонус/штраф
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
    $adj = 0;
}

// Акча эсептөө
$base_salary = $total_hours * $rate;
$total_salary = $base_salary + $adj;

include("header.php");
?>

<div class="container py-4">
    <!-- Welcome Card -->
    <div class="card employee-card mb-4">
        <div class="card-header bg-gradient">
            <h4 class="mb-0">👋 Добро пожаловать, <?= htmlspecialchars($fullname) ?>!</h4>
        </div>
        <div class="card-body">
            <p class="mb-0">Вы вошли как сотрудник. Используйте панель навигации выше для доступа ко всем функциям.</p>
        </div>
    </div>

    <?php if(!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            ⚠️ <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); endif; ?>
    
    <?php if(!empty($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            ✅ <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); endif; ?>

    <!-- Attendance Card -->
    <?php
    // normalize in/out for display
    $attIn = null; $attOut = null;
    if($att){
        if(isset($inCol) && $inCol && isset($att[$inCol])) $attIn = $att[$inCol];
        elseif(isset($att['check_in'])) $attIn = $att['check_in'];
        elseif(isset($att['clock_in'])) $attIn = $att['clock_in'];

        if(isset($outCol) && $outCol && isset($att[$outCol])) $attOut = $att[$outCol];
        elseif(isset($att['check_out'])) $attOut = $att['check_out'];
        elseif(isset($att['clock_out'])) $attOut = $att['clock_out'];
    }
    ?>

    <div class="card employee-card mb-4">
        <div class="card-header bg-gradient">
            <h5 class="mb-0">⏱️ Учет времени</h5>
        </div>
        <div class="card-body">
            <?php if (!$att || !$attIn): ?>
                <p class="text-muted mb-3">Вы еще не отметили время прихода на работу.</p>
                <form action="/hrm_project/employees/attendance_action.php" method="post">
                    <input type="hidden" name="action" value="clock_in">
                    <button type="submit" class="btn btn-success btn-lg">
                        ⏰ Отметить приход
                    </button>
                </form>

            <?php elseif ($attIn && !$attOut): ?>
                <div class="alert alert-info mb-3">
                    <strong>✅ Приход:</strong> <?= htmlspecialchars($attIn) ?><br>
                    <em>Вы сейчас на рабочем месте...</em>
                </div>
                <form action="/hrm_project/employees/attendance_action.php" method="post">
                    <input type="hidden" name="action" value="clock_out">
                    <button type="submit" class="btn btn-warning btn-lg">
                        🏁 Отметить уход
                    </button>
                </form>

            <?php else: ?>
                <div class="alert alert-success mb-0">
                    <strong>✅ Приход:</strong> <?= htmlspecialchars($attIn) ?><br>
                    <strong>🏁 Уход:</strong> <?= htmlspecialchars($attOut) ?><br>
                    <em>День завершен. Хорошего отдыха!</em>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Summary -->
    <div class="card employee-card mb-4">
        <div class="card-header bg-gradient">
            <h5 class="mb-0">📊 Месячная сводка</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-label">Всего часов</div>
                        <div class="stat-value text-primary"><?= round($total_hours, 1) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-label">Часовая ставка</div>
                        <div class="stat-value text-info"><?= number_format($rate, 2) ?> ₽</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-label">Базовая зарплата</div>
                        <div class="stat-value text-success"><?= number_format($base_salary, 2) ?> ₽</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-label">Корректировки</div>
                        <div class="stat-value <?= $adj >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= number_format($adj, 2) ?> ₽
                        </div>
                    </div>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <h4 class="mb-0">
                    <span class="text-muted">Итого:</span>
                    <span class="text-employee-primary fw-bold"><?= number_format($total_salary, 2) ?> ₽</span>
                </h4>
            </div>
        </div>
    </div>

    <!-- Chat Section -->
    <div class="card employee-card">
        <div class="card-header bg-gradient">
            <h5 class="mb-0">💬 Корпоративный чат</h5>
        </div>
        <div class="card-body">
            <div id="chatbox" class="chat-box mb-3"></div>
            <?php
            // fetch managers/contacts for private messages
            $contacts = [];
            $cr = $conn->query("SELECT id, fullname FROM users WHERE role IN ('manager','employee_manager') ORDER BY fullname");
            if($cr){ while($r = $cr->fetch_assoc()) $contacts[] = $r; }
            ?>
            <form id="chatfrm" class="d-flex gap-2">
                <input type="text" id="msg" class="form-control" placeholder="Введите сообщение..." autocomplete="off">
                <select id="receiver_id" class="form-select" style="max-width: 200px;">
                    <option value="">Всем (общий)</option>
                    <?php foreach($contacts as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['fullname']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">
                    📤 Отправить
                </button>
            </form>
        </div>
    </div>
</div>

<style>
.bg-gradient {
    background: linear-gradient(135deg, var(--employee-primary), var(--employee-accent));
    color: white;
}
.stat-card {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid var(--employee-primary);
}
.stat-label {
    font-size: 0.875rem;
    color: #6c757d;
    margin-bottom: 0.5rem;
}
.stat-value {
    font-size: 1.5rem;
    font-weight: 600;
}
.chat-box {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1rem;
    height: 300px;
    overflow-y: auto;
    background: #f8f9fa;
}
.chat-row {
    padding: 0.5rem;
    margin-bottom: 0.5rem;
    background: white;
    border-radius: 6px;
    border-left: 3px solid var(--employee-primary);
}
.chat-row strong {
    color: var(--employee-primary);
}
</style>

<script>
const senderId = <?=json_encode($sessionUserId)?>;

async function tryEndpoints(urls, options){
    for(const u of urls){
        try{
            const res = await fetch(u, options);
            const text = await res.text();
            try{ return {res, data: JSON.parse(text)}; } catch(e){
                const cleaned = tryRecoverJson(text);
                if(cleaned !== null){
                    try{ return {res, data: JSON.parse(cleaned)}; } catch(err){ /* fall through */ }
                }
                return {res, data: null, text};
            }
        }catch(e){ /* try next */ }
    }
    return null;
}

function tryRecoverJson(text){
    if(!text || typeof text !== 'string') return null;
    // remove BOM
    let s = text.replace(/^[\uFEFF\s]+/, '');
    s = s.trim();
    // find first JSON opener ([ or {)
    const firstIdx = Math.min(
        s.indexOf('{') === -1 ? Infinity : s.indexOf('{'),
        s.indexOf('[') === -1 ? Infinity : s.indexOf('[')
    );
    if(firstIdx === Infinity) return null;
    s = s.slice(firstIdx);
    // basic cleanup: remove trailing commas before ] or }
    s = s.replace(/,\s*([}\]])/g, '$1');
    return s;
}

async function loadChat(){
    const urls = ['/hrm_project/employees/chat_api.php','/hrm_project/manager/chat.php'];
    const out = await tryEndpoints(urls, { method:'GET' });
    if(!out){ console.warn('No chat endpoint responded'); return; }
    const data = out.data || [];
    if(!Array.isArray(data)) return;
    if(data.length === 0){
        document.getElementById('chatbox').innerHTML = '<div style="color:#999;text-align:center;padding:2rem;">Пока нет сообщений</div>';
        return;
    }
    const chatHtml = data.map(m=>
        `<div class="chat-row"><strong>${m.sender_name || m.user || 'User'}</strong>${m.receiver_name?(' → <em>'+m.receiver_name+'</em>'):''}: ${m.message} <small style="color:#999">${m.created_at}</small></div>`
    ).join('');
    const box = document.getElementById('chatbox');
    box.innerHTML = chatHtml;
    box.scrollTop = box.scrollHeight;
}

loadChat();
setInterval(loadChat, 3000);

document.getElementById('chatfrm').addEventListener('submit', async e=>{
    e.preventDefault();
    let msg = document.getElementById('msg').value.trim();
    if(msg){
        const urls = ['/hrm_project/employees/chat_api.php','/hrm_project/manager/chat.php'];
        let success = false;
        for(const u of urls){
            try{
                const receiver = document.getElementById('receiver_id') ? (document.getElementById('receiver_id').value || null) : null;
                const payload = { message: msg, sender_id: senderId };
                if(receiver) payload.receiver_id = receiver;
                const res = await fetch(u, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
                const data = await res.json().catch(()=>null);
                if(res.ok && (!data || data.status !== 'error')){ success = true; break; }
                if(data && data.status === 'error') { alert('Ошибка: ' + (data.error||'unknown')); break; }
            }catch(e){ /* try next */ }
        }
        if(success){ document.getElementById('msg').value = ''; loadChat(); }
        else { alert('Не удалось отправить сообщение'); }
    }
});
</script>

<?php include("footer.php"); ?>
