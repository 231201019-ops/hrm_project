<?php
session_start();
include(__DIR__ . "/../config/db.php"); // provides $conn

// ---- LOGIN CHECK ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = $_POST['username'];
    $password = $_POST['password'];

    // fullname бар, ошондуктан SELECTке кошобуз
    $sql = "SELECT id, username, fullname, password, role 
            FROM users 
            WHERE username=? AND role='employee'";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("SQL Prepare Error: " . $conn->error);
    }

    // bind username
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // ---- USER FOUND ----
    if ($user) {

        // Password verify
        if (password_verify($password, $user['password'])) {

            // ---- SAVE SESSION ----
            $_SESSION['user'] = [
                'id'        => $user['id'],
                'username'  => $user['username'],
                'fullname'  => $user['fullname'],
                'role'      => $user['role']
            ];

            // Backwards-compat session keys used elsewhere
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['fullname'] = $user['fullname'];

            header("Location: employee_dashboard.php");
            exit;

        } else {
            $msg = "Wrong password!";
        }

    } else {
        $msg = "Employee not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход сотрудника - HRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .login-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
        }
        .login-card {
            max-width: 450px;
            width: 100%;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 86, 179, 0.3);
            padding: 2.5rem;
        }
        .login-card h2 {
            color: #0056b3;
            margin-bottom: 1.5rem;
            font-weight: 700;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <h2>👤 Вход для сотрудников</h2>

            <?php if(!empty($msg ?? null)): ?>
                <div class="alert alert-danger mb-3"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label">Имя пользователя</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Пароль</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-2">Войти</button>
                <a href="../index.php" class="btn btn-back w-100">← На главную</a>
            </form>
        </div>
    </div>
</body>
</html>
