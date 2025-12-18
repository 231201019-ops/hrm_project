<?php
include("../config/db.php");
require_once("tcpdf_min/TCPDF-main/tcpdf.php");
 // tcpdf папкасын туура жол менен кой

$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica','',12);

$html = '<h3>Айлык отчет</h3><table border="1" cellpadding="5"><tr>
<th>ID</th><th>Кызматкер</th><th>Сумма</th><th>Ай</th><th>Жыл</th><th>Статус</th></tr>';

$res = $conn->query("SELECT s.id, e.fullname, s.amount, s.month, s.year, s.status
                     FROM salaries s
                     JOIN employees e ON s.employee_id=e.id");

while($row = $res->fetch_assoc()){
    $html .= "<tr>
                <td>{$row['id']}</td>
                <td>{$row['fullname']}</td>
                <td>{$row['amount']}</td>
                <td>{$row['month']}</td>
                <td>{$row['year']}</td>
                <td>{$row['status']}</td>
              </tr>";
}
$html .= '</table>';

$pdf->writeHTML($html,true,false,true,false,'');
$pdf->Output('salary.pdf','D'); // браузерге жүктөө
exit;
?>
