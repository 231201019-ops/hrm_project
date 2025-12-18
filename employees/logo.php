<?php
session_start();

// Сохраняем роль ДО удаления сессии
$role = $_SESSION['role'] ?? '';

session_unset();
session_destroy();

// Определяем страницу входа в зависимости от роли
switch($role){
    case 'employee':
        $loginPage = 'employees/employee_login.php';
        break;
    case 'employee_manager':
        $loginPage = 'manager/manager_login.php';
        break;
    case 'admin':
        $loginPage = 'admin/admin_login.php';
        break;
    default:
        $loginPage = 'index.php';
}

header("Location: ../$loginPage");
exit;
