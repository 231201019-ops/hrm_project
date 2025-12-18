<?php
session_start();
include("config/db.php");


if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin': header("Location: admin/dashboard.php"); exit;
        case 'project_manager': header("Location: manager_project/dashboard.php"); exit;
        case 'salary_manager': header("Location: manager_salary/dashboard.php"); exit;
        case 'sales_manager': header("Location: manager_sales/dashboard.php"); exit;
        case 'employee_manager': header("Location: manager/dashboard.php"); exit;
        case 'vip_manager': header("Location: manager_vip/dashboard.php"); exit;
        default: echo "Сиздин ролуңузга панель орнотулган эмес!"; exit;
    }
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Бардык талааларды толтуруңуз!";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        if (!$stmt) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows === 1) {
                $user = $res->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    switch ($user['role']) {
                        case 'admin': header("Location: admin/dashboard.php"); exit;
                        case 'project_manager': header("Location: manager_project/dashboard.php"); exit;
                        case 'salary_manager': header("Location: manager_salary/dashboard.php"); exit;
                        case 'sales_manager': header("Location: manager_sales/dashboard.php"); exit;
                        case 'employee_manager': header("Location: manager/dashboard.php"); exit;
                        case 'vip_manager': header("Location: manager_vip/dashboard.php"); exit;
                        default:
                            $error = "Сиздин ролуңузга панель орнотулган эмес!";
                    }
                } else {
                    $error = "Сырсөз туура эмес!";
                }
            } else {
                $error = "Колдонуучу табылган жок!";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="utf-8">
<title>HR Login - Office Professional</title>
<style>
    body {
        margin: 0;
        padding: 0;
        height: 100vh;
        font-family: 'Segoe UI', Tahoma, sans-serif;
        display: flex;
        justify-content: center;
        align-items: center;

        /* Office professional фон сүрөтү */
        background: url("images/p.jpg") no-repeat center center;
        background-size: cover;
        position: relative;
    }

    /* Dark overlay */
    body::before {
        content: "";
        position: absolute;
        top:0; left:0;
        width:100%; height:100%;
        background: rgba(0,0,0,0.4);
        z-index:0;
    }

    .login-card {
        position: relative;
        z-index:1;
        width: 380px;
        padding: 35px;
        background: rgba(255,255,255,0.95);
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
        from {opacity:0; transform: translateY(-15px);}
        to {opacity:1; transform: translateY(0);}
    }

    h4 {
        text-align: center;
        margin-bottom: 25px;
        color: #1f3b60;
        font-size: 22px;
        letter-spacing: 1px;
    }

    .form-control {
        width: 100%;
        padding: 12px;
        margin-top: 12px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 15px;
        outline: none;
        transition: 0.25s;
    }

    .form-control:focus {
        border-color: #1f6feb;
        box-shadow: 0 0 6px rgba(31,110,235,0.4);
    }

    .btn-primary {
        width: 100%;
        padding: 12px;
        margin-top: 20px;
        background: #1f6feb;
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
    }

    .btn-primary:hover {
        background: #1557b1;
        transform: scale(1.02);
    }

    .alert-danger {
        background: #f8d7da;
        color: #842029;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 15px;
    }

    label {
        font-size: 14px;
        color: #333;
    }
</style>
</head>
<body>
    <div class="login-card">
        <h4>Кирүү панели</h4>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div>
                <label>Колдонуучу</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div>
                <label>Пароль</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn-primary" type="submit">Кирүү</button>
        </form>
    </div>
</body>
</html>
