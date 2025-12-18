<?php
$password = "1414"; // Колдонуучунун паролу
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
?>
