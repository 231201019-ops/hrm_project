<?php
include(__DIR__ . '/config/db.php');

echo "=== ATTENDANCE TABLE STRUCTURE ===\n";
$cols = $conn->query("SHOW COLUMNS FROM attendance");
echo "Columns found:\n";
while($col = $cols->fetch_assoc()){
    echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
}

echo "\n=== ATTENDANCE RECORDS (last 10) ===\n";
$r = $conn->query('SELECT * FROM attendance ORDER BY id DESC LIMIT 10');
if($r && $r->num_rows > 0){
    while($row = $r->fetch_assoc()){
        echo json_encode($row) . "\n";
    }
} else {
    echo "No records found\n";
}

echo "\n=== EMPLOYEES TABLE ===\n";
$emp = $conn->query("SELECT id, user_id, full_name FROM employees LIMIT 5");
while($e = $emp->fetch_assoc()){
    echo "emp_id=" . $e['id'] . ", user_id=" . $e['user_id'] . ", name=" . $e['full_name'] . "\n";
}
?>
