<?php
include("../config/db.php");

// Excel файлга жөнөтүү үчүн header
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"salary.xls\"");

// Таблица башы
echo "<table border='1'>";
echo "<tr>
        <th>ID</th>
        <th>Кызматкер</th>
        <th>Сумма</th>
        <th>Ай</th>
        <th>Жыл</th>
        <th>Статус</th>
      </tr>";

// Салуу жазуулары
$res = $conn->query("SELECT s.id, e.fullname, s.amount, s.month, s.year, s.status
                     FROM salaries s
                     JOIN employees e ON s.employee_id=e.id
                     ORDER BY s.year DESC, s.month DESC");

while($row = $res->fetch_assoc()){
    echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['fullname']}</td>
            <td>{$row['amount']}</td>
            <td>{$row['month']}</td>
            <td>{$row['year']}</td>
            <td>{$row['status']}</td>
          </tr>";
}

echo "</table>";
exit;
?>
