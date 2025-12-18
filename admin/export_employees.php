<?php
include("../config/db.php");

// Excel түзүү (PhpSpreadsheet жок болсо жөнөкөй CSV)
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="employees.csv"');
$output=fopen('php://output','w');
fputcsv($output,['ID','Name','Department']);
$res=$conn->query("SELECT id, username, department FROM employees");
if($res){
    while($row=$res->fetch_assoc()){
        fputcsv($output,[$row['id'],$row['username'],$row['department']]);
    }
}
fclose($output);
exit;
?>
