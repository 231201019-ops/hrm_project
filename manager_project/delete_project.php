
<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'project_manager'){
    header("Location: ../index.php"); exit;
}

$id = (int)($_GET['id'] ?? 0);

// Архивге көчүрүү
$stmt = $conn->prepare("
    INSERT INTO projects_archive
    (id, name, client, budget, deadline, project_manager_id, created_at, status, start_date, end_date, deleted_by, deleted_at)
    SELECT id, name, client, budget, deadline, project_manager_id, created_at, status, start_date, end_date, ?, NOW()
    FROM projects WHERE id=?
");
$stmt->bind_param("ii", $_SESSION['user_id'], $id);

$stmt->bind_param("i", $id);

if($stmt->execute()){
    // Эски проектти өчүрүү
    $conn->query("DELETE FROM projects WHERE id=$id");
}

$stmt->close();

// Архив барагына багыттоо
header("Location: archive_projects.php");
exit;
?>
