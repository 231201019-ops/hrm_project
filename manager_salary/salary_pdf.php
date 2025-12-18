<?php
session_start();
include("../config/db.php");
require("fpdf.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php"); exit;
}

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,'Айлык отчет',0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(20,10,'ID',1);
$pdf->Cell(60,10,'Employee',1);
$pdf->Cell(30,10,'Amount',1);
$pdf->Cell(30,10,'Month',1);
$pdf->Cell(30,10,'Year',1);
$pdf->Ln();

$pdf->SetFont('Arial','',11);

$result = $conn->query("
SELECT s.id, s.amount, s.month, e.fullname
FROM salaries s
LEFT JOIN employees e ON e.user_id=s.employee_id
ORDER BY s.id DESC
");

while($row = $result->fetch_assoc()){
    $pdf->Cell(20,10,$row['id'],1);
    $pdf->Cell(60,10,$row['fullname'] ?? 'No Name',1);
    $pdf->Cell(30,10,$row['amount'],1);
    $pdf->Cell(30,10,$row['month'],1);
    $pdf->Cell(30,10,date('Y', strtotime($row['month'])),1);
    $pdf->Ln();
}

$pdf->Output();
