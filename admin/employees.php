<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include("../config/db.php");
include("../includes/header.php");
?>

<!-- Sidebar -->
<div class="sidebar">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='dashboard.php') echo 'active'; ?>">Dashboard</a>
        </li>

        <li class="nav-item nav-header mt-3"><strong>Кызматкерлер</strong></li>
        <li class="nav-item">
            <a href="employees.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='employees.php') echo 'active'; ?>">Бардык кызматкерлер</a>
        </li>
        <li class="nav-item">
            <a href="add_employee.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='add_employee.php') echo 'active'; ?>">Кызматкер кошуу</a>
        </li>

        <li class="nav-item nav-header mt-3"><strong>Менеджерлер</strong></li>
        <li class="nav-item">
            <a href="managers.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='managers.php') echo 'active'; ?>">Бардык менеджерлер</a>
        </li>
        <li class="nav-item">
            <a href="add_manager.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='add_manager.php') echo 'active'; ?>">Менеджер кошуу</a>
        </li>

        <li class="nav-item mt-3">
            <a href="logout.php" class="nav-link">Чыгуу</a>
        </li>
    </ul>
</div>

<?php
$search = trim($_GET['search'] ?? '');
$sql = "SELECT e.*, u.username, u.fullname AS user_fullname FROM employees e LEFT JOIN users u ON e.user_id = u.id ";
if($search){
    $sql .= "WHERE e.fullname LIKE ? OR e.email LIKE ? OR u.username LIKE ? ";
}
// Some schemas may not have e.created_at. Prefer e.id DESC as stable fallback.
// If you later add created_at to employees, you can switch back.
$sql .= "ORDER BY e.id DESC";

$stmt = $conn->prepare($sql);
if($search){
    $like = "%$search%";
    $stmt->bind_param("sss", $like, $like, $like);
}
$stmt->execute();
$res = $stmt->get_result();
?>

<!-- Main content -->
<div class="main">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Кызматкерлер</h3>
        <a href="add_employee.php" class="btn btn-success">Кызматкер кошуу</a>
    </div>

    <form method="GET" class="mb-3">
        <div class="input-group">
            <input type="text" name="search" class="form-control" placeholder="Издөө..." value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-primary">Издөө</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Толук аты</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Бөлүм</th>
                    <th>Кызматы</th>
                    <th>Телефон</th>
                    <th>Өзгөртүү / Өчүрүү</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $res->fetch_assoc()): ?>
                <?php
                    $name = $row['fullname'] ?? $row['full_name'] ?? $row['user_fullname'] ?? $row['username'] ?? '';
                    $email = $row['email'] ?? '';
                    $dept = $row['department'] ?? '';
                    $pos = $row['position'] ?? '';
                    $phone = $row['phone'] ?? '';
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                    <td><?php echo htmlspecialchars($name); ?></td>
                    <td><?php echo htmlspecialchars($email); ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($dept); ?></td>
                    <td><?php echo htmlspecialchars($pos); ?></td>
                    <td><?php echo htmlspecialchars($phone); ?></td>
                    <td>
                        <a href="edit_employee.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Өзгөртүү</a>
                        <a href="delete_employee.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Бул кызматкерди өчүрүү керекпи?');">Өчүрүү</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <footer class="mt-4">
        <small>© 2025 HRMS. Бардык укуктар корголгон.</small>
    </footer>
</div>

<style>
/* Flex layout: Sidebar + Main content */
body {
    display: flex;
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
}

/* Sidebar */
.sidebar {
    width: 220px;
    background: #f8f9fa;
    padding: 20px;
    box-sizing: border-box;
}

/* Main content */
.main {
    flex-grow: 1;
    padding: 20px;
    overflow-x: auto;
}

/* Table styling */
.table {
    width: 100%;
    border-collapse: collapse;
}

.table th, .table td {
    border: 1px solid #ccc;
    padding: 8px;
    text-align: left;
    font-size: 14px;
    white-space: nowrap; /* текст оралбайт */
}

.table-responsive {
    overflow-x: auto;
}

/* Dark mode support */
body.dark-mode {
    background: #1e1e2f;
    color: #fff;
}
body.dark-mode .table, body.dark-mode th, body.dark-mode td {
    color: #fff;
}
body.dark-mode .sidebar {
    background: #2e2e3e;
    color: #fff;
}
</style>

<?php include("../includes/footer.php"); ?>
