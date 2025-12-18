<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");

// Экспорт форматын текшерүү
$format = $_GET['format'] ?? 'csv';
$filename = "projects_export_" . date('Ymd_His');

$result = $conn->query("SELECT id, name, manager_id, created_at, client, start_date, end_date, status FROM projects");
if(!$result){
    die("Query Error: ".$conn->error);
}

// Дата массивин түзүү
$projects = [];
while($row = $result->fetch_assoc()){
    // Менеджердин атын алуу
    $manager = $conn->query("SELECT username FROM users WHERE id=".$row['manager_id'])->fetch_assoc()['username'] ?? 'N/A';
    $projects[] = [
        'ID'=>$row['id'],
        'Name'=>$row['name'],
        'Manager'=>$manager,
        'Client'=>$row['client'],
        'Created At'=>$row['created_at'],
        'Start Date'=>$row['start_date'],
        'End Date'=>$row['end_date'],
        'Status'=>$row['status']
    ];
}

if($format === 'csv'){
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="'.$filename.'.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, array_keys($projects[0]));
    foreach($projects as $p){
        fputcsv($output, $p);
    }
    fclose($output);
    exit;
}

if($format === 'pdf'){
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment;filename="'.$filename.'.pdf"');

    // Жөнөкөй HTML→PDF
    ob_start();
    echo "<h2>Projects Export</h2>";
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr>";
    foreach(array_keys($projects[0]) as $col){
        echo "<th>$col</th>";
    }
    echo "</tr>";
    foreach($projects as $p){
        echo "<tr>";
        foreach($p as $v){
            echo "<td>$v</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    $html = ob_get_clean();

    // PDF түзүү үчүн TCPDFди глобалдык класстан колдонуңуз (или башка HTML→PDF генератор)
    require_once("../includes/html2pdf/html2pdf.class.php"); // Эгер html2pdfди колдонсоң
    $pdf = new HTML2PDF('P','A4','en');
    $pdf->writeHTML($html);
    $pdf->Output($filename.'.pdf','D');
    exit;
}
?>
