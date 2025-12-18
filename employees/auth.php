<?php
session_start();

/**
 * Проверка роли пользователя
 * @param array $roles массив допустимых ролей, например ['employee']
 */
function require_role(array $roles) {
    if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $roles)) {
        header("Location: ../employee_login.php");
        exit;
    }
}
?>
