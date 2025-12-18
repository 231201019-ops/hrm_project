<div class="sidebar">
    <ul class="nav flex-column">
        <!-- Dashboard -->
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='dashboard.php') echo 'active'; ?>">
                Dashboard
            </a>
        </li>

        <!-- Кызматкерлер бөлүгү -->
        <li class="nav-item nav-header mt-3"><strong>Кызматкерлер</strong></li>
        <li class="nav-item">
            <a href="employees.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='employees.php') echo 'active'; ?>">
                Бардык кызматкерлер
            </a>
        </li>
        <li class="nav-item">
            <a href="add_employee.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='add_employee.php') echo 'active'; ?>">
                Кызматкер кошуу
            </a>
        </li>

        <!-- Менеджерлер бөлүгү -->
        <li class="nav-item nav-header mt-3"><strong>Менеджерлер</strong></li>
        <li class="nav-item">
            <a href="managers.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='managers.php') echo 'active'; ?>">
                Бардык менеджерлер
            </a>
        </li>
        <li class="nav-item">
            <a href="add_manager.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='add_manager.php') echo 'active'; ?>">
                Менеджер кошуу
            </a>
        </li>

        <!-- Бөлүмдөр -->
        <li class="nav-item nav-header mt-3"><strong>Бөлүмдөр</strong></li>
        <li class="nav-item">
            <a href="departments.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='departments.php') echo 'active'; ?>">
                Бардык бөлүмдөр
            </a>
        </li>
        <li class="nav-item">
            <a href="add_department.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='add_department.php') echo 'active'; ?>">
                Бөлүм кошуу
            </a>
        </li>

        <!-- Айлыктар -->
        <li class="nav-item nav-header mt-3"><strong>Айлыктар</strong></li>
        <li class="nav-item">
            <a href="salaries_list.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='salaries_list.php') echo 'active'; ?>">
                Бардык айлыктар
            </a>
        </li>
        <li class="nav-item">
            <a href="salaries_archive_admin.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='salaries_archive_admin.php') echo 'active'; ?>">
                📦 Айлыктар архиви
            </a>
        </li>

        <!-- Сатуулар -->
        <li class="nav-item nav-header mt-3"><strong>Сатуулар</strong></li>
        <li class="nav-item">
            <a href="sales_list.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='sales_list.php') echo 'active'; ?>">
                Бардык сатуулар
            </a>
        </li>
        <li class="nav-item">
            <a href="archive_sales_admin.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='archive_sales_admin.php') echo 'active'; ?>">
                📦 Сатуулар архиви
            </a>
        </li>

        <!-- Проекттер бөлүгү -->
        <li class="nav-item nav-header mt-3"><strong>Проекттер</strong></li>
        <li class="nav-item">
            <a href="project_list.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='project_list.php') echo 'active'; ?>">
                Бардык проекттер
            </a>
        </li>
        <li class="nav-item">
            <a href="projects_archive_admin.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='projects_archive_admin.php') echo 'active'; ?>">
                Проекттер архиви
            </a>
        </li>
        <li class="nav-item nav-header mt-3"><strong>Вип сатып алуучулар</strong></li>
        <li class="nav-item">
            <a href="vip_admin.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='vip_admin.php') echo 'active'; ?>">
                Вип сатып алуучулар
            </a>
        </li>
        <li class="nav-item">
            <a href="vip_archive_admin.php" class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='vip_archive_admin.php') echo 'active'; ?>">
                Вип сатып алуучулар архиви
            </a>
        </li>

        <!-- Чыгуу -->
        <li class="nav-item mt-3">
            <a href="hrm_project/logout.php" class="nav-link">Чыгуу</a>
        </li>
    </ul>
</div>

<div class="main">
<?php
include("../includes/footer.php");
?>
