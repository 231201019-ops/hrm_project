<?php
header('Content-Type: application/json');
include("../config/db.php");

// Suppress direct error output; return JSON errors instead
ini_set('display_errors', 0);
error_reporting(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $response = [];

    // Helper: check if column exists
    function colExists($conn, $table, $col){
        $db = $conn->query("SELECT DATABASE() as db")->fetch_assoc()['db'] ?? null;
        if(!$db) return false;
        $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?");
        $stmt->bind_param('sss', $db, $table, $col);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($res['c'] ?? 0) > 0;
    }


    // === 1) Employees Count by Department ===
    $departments = [];
    $empCount = [];

    if(colExists($conn, 'departments', 'id') && colExists($conn, 'departments', 'name')){
        // prefer JOIN-based counting — more reliable than subqueries
        // determine employee->user column
        $empCol = null;
        if(colExists($conn,'employees','user_id')) $empCol = 'user_id';
        elseif(colExists($conn,'employees','employee_id')) $empCol = 'employee_id';

        if($empCol && colExists($conn,'employees','department_id') && colExists($conn,'users','id') && colExists($conn,'users','role')){
                $sql = "SELECT d.id, d.name, COUNT(e.id) AS total " .
                       "FROM departments d " .
                       "LEFT JOIN employees e ON e.department_id = d.id " .
                       "GROUP BY d.id ORDER BY d.name ASC";

            $deptQuery = $conn->query($sql);
            while($dept = $deptQuery->fetch_assoc()){
                $departments[] = $dept['name'];
                $empCount[] = (int)$dept['total'];
            }

            // also count unassigned employees (employees without department)
            $unassigned = 0;
                $resUn = $conn->query("SELECT COUNT(*) AS total FROM employees e WHERE e.department_id IS NULL OR e.department_id=0");
            if($row = $resUn->fetch_assoc()) $unassigned = (int)($row['total'] ?? 0);
            if($unassigned > 0){
                $departments[] = 'Unassigned';
                $empCount[] = $unassigned;
            }

        } else {
            // fallback: simple list of department names (counts unknown)
            $deptQuery = $conn->query("SELECT id, name FROM departments");
            while($dept = $deptQuery->fetch_assoc()){
                $departments[] = $dept['name'];
                $empCount[] = 0;
            }
        }
    }
    $response['departments'] = $departments;
    $response['empCount'] = $empCount;

    // Debug info: include detected mapping and department rows when requested
    if(isset($_GET['debug']) && $_GET['debug']){
        $debug = [];
        $debug['empCol'] = $empCol ?? null;
        $debug['sql'] = $sql ?? null;
        $debug['dept_rows'] = [];
        if(!empty($sql)){
            try{
                $qr = $conn->query($sql);
                while($r = $qr->fetch_assoc()) $debug['dept_rows'][] = $r;
            } catch(Exception $e){
                // fallback to reading departments
                $dq = $conn->query("SELECT id,name FROM departments");
                while($d = $dq->fetch_assoc()) $debug['dept_rows'][] = $d;
            }
        } else {
            $dq = $conn->query("SELECT id,name FROM departments");
            while($d = $dq->fetch_assoc()) $debug['dept_rows'][] = $d;
        }
        $response['debug'] = $debug;
    }

    // === 2) New Employees by Month (Current Year) ===
    $currentYear = date("Y");
    $months = range(1,12);
    $newEmp = array_fill(0, 12, 0);

    if(colExists($conn,'users','created_at') && colExists($conn,'users','role')){
        $empQuery = $conn->query("SELECT MONTH(created_at) AS month, COUNT(*) AS total FROM users WHERE role='employee' AND YEAR(created_at)={$currentYear} GROUP BY MONTH(created_at)");
        while($row = $empQuery->fetch_assoc()){
            $newEmp[(int)$row['month']-1] = (int)$row['total'];
        }
    }
    $response['months'] = $months;
    $response['newEmp'] = $newEmp;

    // === 3) Salary Expense by Month (Current Year) ===
    $salaryTotal = array_fill(0,12,0);
    $salaryMonth = range(1,12);

    if(colExists($conn,'salaries','month') && colExists($conn,'salaries','amount') && colExists($conn,'salaries','year')){
        $salaryQuery = $conn->query("SELECT month, SUM(amount) AS total FROM salaries WHERE year={$currentYear} GROUP BY month");
        while($row = $salaryQuery->fetch_assoc()){
            $monthIndex = array_search((int)$row['month'], $salaryMonth);
            if($monthIndex !== false){
                $salaryTotal[$monthIndex] = (float)$row['total'];
            }
        }
    }
    $response['salaryMonth'] = $salaryMonth;
    $response['salaryTotal'] = $salaryTotal;

    // === 4) Projects Overview ===
    $projLabels = [];
    $projData = [];
    if(colExists($conn,'projects','status')){
        $projQuery = $conn->query("SELECT status, COUNT(*) AS total FROM projects GROUP BY status");
        while($row = $projQuery->fetch_assoc()){
            $projLabels[] = $row['status'];
            $projData[] = (int)$row['total'];
        }
    }
    $response['projLabels'] = $projLabels;
    $response['projData'] = $projData;

    // === 5) VIP Manager Activity ===
    $vipLabels = [];
    $vipData = [];
    if(colExists($conn,'vip_clients','assigned_manager') && colExists($conn,'users','username')){
        $vipQuery = $conn->query("SELECT u.username, COUNT(v.id) AS total FROM vip_clients v JOIN users u ON u.id=v.assigned_manager GROUP BY v.assigned_manager");
        while($row = $vipQuery->fetch_assoc()){
            $vipLabels[] = $row['username'];
            $vipData[] = (int)$row['total'];
        }
    }
    $response['vipLabels'] = $vipLabels;
    $response['vipData'] = $vipData;

    // === 6) Recent Activity ===
    $activities = [];
    if(colExists($conn,'activity_log','user_id') && colExists($conn,'users','username')){
        $actQuery = $conn->query("SELECT u.username FROM activity_log a JOIN users u ON u.id=a.user_id");
        while($row = $actQuery->fetch_assoc()){
            $activities[] = ['username'=>$row['username']];
        }
    }
    $response['activities'] = $activities;

    // === 7) Widget Counts ===
    // Widget counts (only if users/departments tables exist)
    $response['mgrCount'] = 0;
    $response['usersCount'] = 0;
    $response['deptCount'] = 0;
    if(colExists($conn,'users','id') && colExists($conn,'users','role')){
        $empCountTotal = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='employee'")->fetch_assoc();
        $mgrCountTotal = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role IN ('admin','employee_manager','project_manager','sales_manager','salary_manager','vip_manager')")->fetch_assoc();
        $usersCountTotal = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc();
        $response['mgrCount'] = (int)$mgrCountTotal['total'];
        $response['usersCount'] = (int)$usersCountTotal['total'];
    }
    if(colExists($conn,'departments','id')){
        $deptCountTotal = $conn->query("SELECT COUNT(*) AS total FROM departments")->fetch_assoc();
        $response['deptCount'] = (int)$deptCountTotal['total'];
    }

    echo json_encode($response);
    exit;

} catch (
    Exception $e
) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
?>
