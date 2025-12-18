<?php
session_start();
include(__DIR__ . "/../config/db.php"); // $conn MySQLi объект

// lightweight logger for debugging click behavior
function attendance_log($msg){
    $path = __DIR__ . '/attendance_action.log';
    @file_put_contents($path, date('c') . " " . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Employee гана кире алат
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employee'){
    header("Location: ../employee_login.php");
    exit;
}

$sessionUserId = $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? null;

// helper: resolve employees.id from users.id when attendance.employee_id is used
function fetchEmployeeIdFromUser($conn, $userId){
    if(!$userId) return null;
    $q = $conn->prepare("SELECT id FROM employees WHERE user_id=? LIMIT 1");
    if(!$q) return null;
    $q->bind_param("i", $userId);
    $q->execute();
    $res = $q->get_result();
    $row = $res->fetch_assoc();
    if(!empty($row['id'])) return $row['id'];

    // If no employees row exists, try to create a minimal one to satisfy FK
    // Fetch fullname from users
    $u = $conn->prepare("SELECT fullname FROM users WHERE id=? LIMIT 1");
    if(!$u) return null;
    $u->bind_param("i", $userId);
    $u->execute();
    $ur = $u->get_result()->fetch_assoc();
    $fullname = $ur['fullname'] ?? null;

    $ins = $conn->prepare("INSERT INTO employees (user_id, full_name, hired_at) VALUES (?, ?, NOW())");
    if(!$ins) {
        attendance_log('EMP_CREATE_PREPARE_FAILED: ' . $conn->error);
        return null;
    }
    $ins->bind_param("is", $userId, $fullname);
    if(!$ins->execute()){
        attendance_log('EMP_CREATE_EXECUTE_FAILED: ' . $ins->error);
        return null;
    }
    $newId = $conn->insert_id;
    attendance_log('EMP_CREATED id=' . $newId . ' for user_id=' . $userId);
    // return the newly created employees.id
    return $newId;
}
$action = $_POST['action'] ?? '';
$today = date('Y-m-d');

attendance_log('REQUEST: action=' . ($action ?? 'NULL') . ' POST=' . json_encode($_POST) . ' sessionUser=' . json_encode($_SESSION['user'] ?? []));

// detect attendance user column
$userCol = null;
$colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance'");
if($colsRes){
    $cols = [];
    while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
    foreach(['user_id','user','employee_id','userid'] as $c){
        if(in_array($c, $cols)) { $userCol = $c; break; }
    }
}
if(!$userCol) $userCol = 'user_id';

// default bind id is the session user id (users.id). If attendance expects employee_id, resolve it.
$bindId = $sessionUserId;
if($userCol === 'employee_id'){
    $resolved = fetchEmployeeIdFromUser($conn, $sessionUserId);
    if($resolved) {
        $bindId = (int)$resolved;
    } else {
        $_SESSION['error'] = 'No employee record found for your account. Contact admin.';
        header('Location: employee_dashboard.php');
        exit;
    }
}
// detect date-like column
// detect date-like column
$dateCol = null;
foreach(['date','attendance_date','created_at','clock_in','check_in'] as $d){
    if(in_array($d, $cols)) { $dateCol = $d; break; }
}
// if no date-like column found, set to null and we'll use fallback logic
if(!$dateCol) $dateCol = null;

// detect in/out column names
$inCol = null; $outCol = null;
foreach(['clock_in','check_in','checkin'] as $c){ if(in_array($c,$cols)){ $inCol=$c; break; } }
foreach(['clock_out','check_out','checkout'] as $c){ if(in_array($c,$cols)){ $outCol=$c; break; } }

// detect hours column (optional)
$hoursCol = null;
foreach(['total_hours','hours','worked_hours','duration'] as $hc){ if(in_array($hc,$cols)){ $hoursCol=$hc; break; } }

// Clock In
if($action === 'clock_in'){
    if($dateCol && $inCol && $dateCol !== $inCol){
        $sql = "INSERT INTO attendance(`".$userCol."`, `".$dateCol."`, `".$inCol."`) VALUES (?,?,NOW())";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED: ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("is", $bindId, $today);
    } elseif($inCol){
        // table uses an in-column datetime (e.g. clock_in or check_in)
        $sql = "INSERT INTO attendance(`".$userCol."`, `".$inCol."`) VALUES (?, NOW())";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED: ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("i", $bindId);
    } else {
        // no time/date columns: insert minimal row with user reference only
        $sql = "INSERT INTO attendance(`".$userCol."`) VALUES (?)";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED: ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("i", $bindId);
    }
    if(!$stmt->execute()){
        attendance_log('EXECUTE FAILED (clock_in): ' . $stmt->error . ' SQL=' . $sql . ' bindId=' . $bindId);
        $_SESSION['error'] = 'DB execute failed: ' . $stmt->error;
    } else {
        attendance_log('Clock in succeeded for bindId=' . $bindId);
        $_SESSION['success'] = 'Clock in recorded.';
    }
}

// Clock Out
if($action === 'clock_out'){
    // choose columns for in/out/time calculation
    $in = $inCol ?? null;
    $out = $outCol ?? null;

    if($dateCol && $in && $out){
        // date column exists and we have both in/out columns
        $hoursSql = $hoursCol ? ", `".$hoursCol."`=TIMESTAMPDIFF(MINUTE, `".$in."`, COALESCE(`".$out."`, NOW()))/60" : "";
        $sql = "UPDATE attendance SET `".$out."`=NOW()" . $hoursSql . " WHERE `".$userCol."`=? AND DATE(`".$dateCol."`)=?";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED (clock_out): ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("is", $bindId, $today);
        if(!$stmt->execute()){
            attendance_log('EXECUTE FAILED (clock_out): ' . $stmt->error . ' SQL=' . $sql . ' bindId=' . $bindId);
            $_SESSION['error'] = 'DB execute failed: ' . $stmt->error;
        } else {
            attendance_log('Clock out (case1) succeeded for bindId=' . $bindId);
            $_SESSION['success'] = 'Clock out recorded.';
        }
    } elseif($in && $out){
        // no separate date column but have in/out columns: match by DATE(in)
        $hoursSql = $hoursCol ? ", `".$hoursCol."`=TIMESTAMPDIFF(MINUTE, `".$in."`, COALESCE(`".$out."`, NOW()))/60" : "";
        $sql = "UPDATE attendance SET `".$out."`=NOW()" . $hoursSql . " WHERE `".$userCol."`=? AND DATE(`".$in."`)=?";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED (clock_out2): ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("is", $bindId, $today);
        if(!$stmt->execute()){
            attendance_log('EXECUTE FAILED (clock_out2): ' . $stmt->error . ' SQL=' . $sql . ' bindId=' . $bindId);
            $_SESSION['error'] = 'DB execute failed: ' . $stmt->error;
        } else { attendance_log('Clock out (case2) succeeded for bindId=' . $bindId); $_SESSION['success']='Clock out recorded.'; }
    } elseif($in){
        // only in column exists: set out now on latest open row
        $hoursSql = $hoursCol ? ", `".$hoursCol."`=TIMESTAMPDIFF(MINUTE, `".$in."`, NOW())/60" : "";
        $sql = "UPDATE attendance SET `".($out ?? 'check_out')."`=NOW()" . $hoursSql . " WHERE id=(SELECT id FROM (SELECT id FROM attendance WHERE `".$userCol."`=? AND (`".($out ?? 'check_out')."` IS NULL OR `".($out ?? 'check_out')."`='') ORDER BY id DESC LIMIT 1) as t)";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED (clock_out3): ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("i", $bindId);
        if(!$stmt->execute()){
            attendance_log('EXECUTE FAILED (clock_out3): ' . $stmt->error . ' SQL=' . $sql . ' bindId=' . $bindId);
            $_SESSION['error'] = 'DB execute failed: ' . $stmt->error;
        } else { attendance_log('Clock out (case3) succeeded for bindId=' . $bindId); $_SESSION['success']='Clock out recorded.'; }
    } else {
        // no time columns: update latest row (no hours)
        $sql = "UPDATE attendance SET `".($out ?? 'check_out')."`=NOW() WHERE id=(SELECT id FROM (SELECT id FROM attendance WHERE `".$userCol."`=? ORDER BY id DESC LIMIT 1) as t)";
        $stmt = $conn->prepare($sql);
        if(!$stmt){ attendance_log('PREPARE FAILED (clock_out4): ' . $conn->error); $_SESSION['error']='DB prepare failed'; header('Location: employee_dashboard.php'); exit; }
        $stmt->bind_param("i", $bindId);
        if(!$stmt->execute()){
            attendance_log('EXECUTE FAILED (clock_out4): ' . $stmt->error . ' SQL=' . $sql . ' bindId=' . $bindId);
            $_SESSION['error'] = 'DB execute failed: ' . $stmt->error;
        } else { attendance_log('Clock out (case4) succeeded for bindId=' . $bindId); $_SESSION['success']='Clock out recorded.'; }
    }
}

attendance_log('Redirecting back to dashboard. session error=' . ($_SESSION['error'] ?? 'null') . ' success=' . ($_SESSION['success'] ?? 'null'));
header("Location: employee_dashboard.php");
exit;
