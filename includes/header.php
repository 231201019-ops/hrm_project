<?php
if(!isset($_SESSION)) session_start();
if(!isset($_SESSION['username'])){
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>Курулуш компания</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { padding-top: 70px; }
.sidebar { width: 200px; position: fixed; top: 70px; left: 0; bottom: 0; background: #f8f9fa; padding: 15px; overflow-y: auto; }
.main { margin-left: 220px; padding: 20px; }
.nav-link.active { font-weight: bold; color: #0d6efd; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">Курулуш компания</a>
    <div class="collapse navbar-collapse justify-content-end">
      <ul class="navbar-nav">
        <li class="nav-item">
          <span class="navbar-text text-white me-3"><?php echo htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']); ?></span>
        </li>
        <li class="nav-item">
          <a class="btn btn-sm btn-outline-light" href="../logout.php">Чыгуу</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
