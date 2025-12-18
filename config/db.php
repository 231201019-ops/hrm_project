<?php
/* DB connection with simple fallback ports (tries 3306 then 3307).
   Keeps credentials the same; prefer to change these via env/config in production.
*/
$username = "root";
$password = "";
$dbname = "hrms_db";

$hosts = [
    ['host' => '127.0.0.1', 'port' => 3307],
    ['host' => '127.0.0.1', 'port' => 3306],
    ['host' => 'localhost',   'port' => 3307]
];

$conn = null;
foreach($hosts as $h){
    // @ suppresses warnings; we'll check connect_errno
    $tmp = @new mysqli($h['host'], $username, $password, $dbname, $h['port']);
    if($tmp && !$tmp->connect_errno){
        $conn = $tmp;
        break;
    }
}

if(!$conn || $conn->connect_errno){
    // Friendly error: guide user how to fix
    $err = $conn ? $conn->connect_error : 'Unable to establish MySQL connection.';
    die("Database connection failed: " . htmlspecialchars($err) . "\n\nPlease start MySQL (XAMPP) or verify host/port in config/db.php");
}

?>