<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");

// Search талаасы
$search = trim($_GET['search'] ?? '');

// 1️⃣ Кызматкерлерди алуу
$emp_sql = "SELECT * FROM employees WHERE 1";
if($search){
    $emp_sql .= " AND (fullname LIKE ? OR email LIKE ? OR position LIKE ? OR department LIKE ?)";
}
$emp_stmt = $conn->prepare($emp_sql);
if($search){
    $like = "%$search%";
    $emp_stmt->bind_param("ssss", $like, $like, $like, $like);
}
$emp_stmt->execute();
$emp_res = $emp_stmt->get_result();

// 2️⃣ Менеджерлерди алуу
$roles = ['employee_manager','sales_manager','project_manager','salary_manager','vip_manager'];
$role_str = implode("','", $roles);
$mgr_sql = "SELECT * FROM users WHERE role IN ('$role_str')";
if($search){
    $mgr_sql .= " AND (fullname LIKE ? OR username LIKE ?)";
}
$mgr_stmt = $conn->prepare($mgr_sql);
if($search){
    $mgr_stmt->bind_param("ss", $like, $like);
}
$mgr_stmt->execute();
$mgr_res = $mgr_stmt->get_result();
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Бардык колдонуучулар</h3>
        <div>
            <a href="add_employee.php" class="btn btn-success">Кызматкер кошуу</a>
            <a href="add_manager.php" class="btn btn-success">Менеджер кошуу</a>
        </div>
    </div>

<form method="GET" class="mb-3">
    <div class="input-group">
        <input type="text" name="search" class="form-control" placeholder="Издөө..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-primary">Издөө</button>
    </div>
</form>

<table class="table table-bordered table-striped bg-white">
    <thead>
        <tr>
            <th>#</th>
            <th>Толук аты</th>
            <th>Email</th>
            <th>Логин</th>
            <th>Роль</th>
            <th>Бөлүм</th>
            <th>Кызматы</th>
            <th>Телефон</th>
            <th>Өзгөртүү / Өчүрүү</th>
        </tr>
    </thead>
    <tbody>
        <!-- Кызматкерлер -->
        <?php while($row = $emp_res->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td>-</td>
                <td>Кызматкер</td>
                <td><?php echo htmlspecialchars($row['department']); ?></td>
                <td><?php echo htmlspecialchars($row['position']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td>
                    <a href="edit_employee.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Өзгөртүү</a>
                    <a href="delete_employee.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Бул кызматкерди өчүрүү керекпи?');">Өчүрүү</a>
                </td>
            </tr>
        <?php endwhile; ?>

        <!-- Менеджерлер -->
        <?php while($row = $mgr_res->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                <td>-</td>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td>
                    <?php 
                        switch($row['role']){
                            case 'employee_manager': echo 'Кызматкерлердин менеджери'; break;
                            case 'sales_manager': echo 'Сатуу менеджери'; break;
                            case 'project_manager': echo 'Проект менеджери'; break;
                            case 'salary_manager': echo 'Айлык акы берүүчү менеджер'; break;
                            case 'vip_manager': echo 'VIP кызматкерлер менен байланыш курган менеджер'; break;
                            default: echo $row['role'];
                        }
                    ?>
                </td>
                <td>-</td>
                <td>-</td>
                <td>
                    <a href="edit_manager.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Өзгөртүү</a>
                    <a href="delete_manager.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Бул менеджерди өчүрүү керекпи?');">Өчүрүү</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</div>

<?php include("../includes/footer.php"); ?>
