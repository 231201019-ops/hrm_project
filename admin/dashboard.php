<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");
?>

<style>
body.dark-mode { background:#1e1e2f; color:#fff; }
.card.dark-mode { background:#2e2e3e; }
</style>

<div class="container mt-4">

    <div class="d-flex justify-content-between mb-3">
        <h3>Dashboard</h3>
        <button id="toggleTheme" class="btn btn-secondary btn-sm">Toggle Dark/Light Mode</button>
    </div>

    <!-- Widgets -->
    <div class="row mt-4" id="widgets">
        <div class="col-md-4 widget" draggable="true">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Кызматкерлер</h5>
                    <p class="card-text" style="font-size:24px;" id="empCount">0</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 widget" draggable="true">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Менеджерлер</h5>
                    <p class="card-text" style="font-size:24px;" id="mgrCount">0</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 widget" draggable="true">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body">
                    <h5 class="card-title">Жалпы колдонуучулар</h5>
                    <p class="card-text" style="font-size:24px;" id="totalUsers">0</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Filter -->
    <div class="row mb-3">
        <div class="col-md-12">
            <input type="text" id="searchInput" class="form-control" placeholder="Search Employees / Projects / VIP...">
        </div>
    </div>

    <!-- Graphs -->
    <div class="row mt-4" id="graphs">
        <div class="col-md-4 card p-3 widget" draggable="true">
            <h5>Employees by Department</h5>
            <p>Total: <span id="totalEmpDept">0</span></p>
            <canvas id="empChart"></canvas>
        </div>
        <div class="col-md-4 card p-3 widget" draggable="true">
            <h5>New Employees by Month</h5>
            <p>New This Year: <span id="totalNewEmp">0</span></p>
            <canvas id="newEmpChart"></canvas>
        </div>
        <div class="col-md-4 card p-3 widget" draggable="true">
            <h5>Salary Expense by Month</h5>
            <p>Total Paid: $<span id="totalSalary">0</span></p>
            <canvas id="salaryChart"></canvas>
        </div>
        <div class="col-md-6 card p-3 mt-3 widget" draggable="true">
            <h5>Projects Overview</h5>
            <p>Total Projects: <span id="totalProjects">0</span></p>
            <canvas id="projectChart"></canvas>
        </div>
        <div class="col-md-6 card p-3 mt-3 widget" draggable="true">
            <h5>VIP Manager Activity</h5>
            <p>Total VIP Contacts: <span id="totalVIP">0</span></p>
            <canvas id="vipChart"></canvas>
        </div>
        <div class="col-md-12 card p-3 mt-4 widget" draggable="true">
            <h5>Recent Activity Overview</h5>
            <canvas id="activityChart"></canvas>
        </div>
    </div>

    <div class="mt-4">
        <a href="export_employees.php" class="btn btn-success btn-sm">Export Employees Excel</a>
        <a href="export_projects.php" class="btn btn-info btn-sm">Export Projects Excel</a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {

    // Toggle Dark Mode
    document.getElementById("toggleTheme").addEventListener("click", () => {
        document.body.classList.toggle("dark-mode");
        document.querySelectorAll(".card").forEach(c => c.classList.toggle("dark-mode"));
    });

    // Drag & Drop Widgets
    let dragged;
    document.querySelectorAll(".widget").forEach(w => {
        w.addEventListener("dragstart", e => { dragged = w; });
        w.addEventListener("dragover", e => e.preventDefault());
        w.addEventListener("drop", e => {
            if(dragged && dragged !== w){
                w.parentNode.insertBefore(dragged, w);
            }
        });
    });

    // Fetch stats.php
    fetch("stats.php")
    .then(res => res.json())
    .then(data => {

        const empCount = data.empCount || [0];
        const mgrCount = data.mgrCount || 0;
        const usersCount = data.usersCount || 0;
        const totalNewEmp = data.newEmp || [0];
        const salaryTotal = data.salaryTotal || [0];
        const projData = data.projData || [0];
        const vipData = data.vipData || [0];
        const departments = data.departments || ['No Department'];
        const months = data.months || [new Date().getMonth()+1];
        const salaryMonth = data.salaryMonth || [new Date().getMonth()+1];
        const projLabels = data.projLabels || ['No Projects'];
        const vipLabels = data.vipLabels || ['No Data'];
        const activities = data.activities || [];

        // Update counts
        document.getElementById("empCount").innerText = empCount.reduce((a,b)=>a+b,0);
        document.getElementById("mgrCount").innerText = mgrCount;
        document.getElementById("totalUsers").innerText = usersCount;
        document.getElementById("totalEmpDept").innerText = empCount.reduce((a,b)=>a+b,0);
        document.getElementById("totalNewEmp").innerText = totalNewEmp.reduce((a,b)=>a+b,0);
        document.getElementById("totalSalary").innerText = salaryTotal.reduce((a,b)=>a+b,0);
        document.getElementById("totalProjects").innerText = projData.reduce((a,b)=>a+b,0);
        document.getElementById("totalVIP").innerText = vipData.reduce((a,b)=>a+b,0);

        // Charts
        new Chart(document.getElementById("empChart"), {
            type: "pie",
            data: { labels:departments, datasets:[{data:empCount, backgroundColor:['#007bff','#28a745','#ffc107','#dc3545','#6c757d']}] },
            options: { responsive:true, plugins:{ legend:{ position:'bottom' } } }
        });

        new Chart(document.getElementById("newEmpChart"), {
            type: "bar",
            data: { labels:months.map(m=>'Month '+m), datasets:[{label:'New Employees', data:totalNewEmp, backgroundColor:'#17a2b8'}] },
            options: { responsive:true, plugins:{ legend:{ display:false } }, scales:{ y:{ beginAtZero:true } } }
        });

        new Chart(document.getElementById("salaryChart"), {
            type: "line",
            data: { labels:salaryMonth.map(m=>'Month '+m), datasets:[{label:'Salary Expense', data:salaryTotal, borderColor:'#ff5733', backgroundColor:'rgba(255,87,51,0.2)', fill:true, tension:0.3}] },
            options: { responsive:true, scales:{ y:{ beginAtZero:true } } }
        });

        new Chart(document.getElementById("projectChart"), {
            type: "doughnut",
            data: { labels:projLabels, datasets:[{data:projData, backgroundColor:['#007bff','#28a745','#ffc107','#dc3545']}] },
            options: { responsive:true, plugins:{ legend:{ position:'bottom' } } }
        });

        new Chart(document.getElementById("vipChart"), {
            type: "bar",
            data: { labels:vipLabels, datasets:[{label:'VIP Contacts', data:vipData, backgroundColor:'#6f42c1'}] },
            options: { responsive:true, scales:{ y:{ beginAtZero:true } }, plugins:{ legend:{ display:false } } }
        });

        // Recent activity
        let actCount = {};
        activities.forEach(a => actCount[a.username] = (actCount[a.username] || 0) + 1);
        const actLabels = Object.keys(actCount).length ? Object.keys(actCount) : ['No Activity'];
        const actData = Object.values(actCount).length ? Object.values(actCount) : [0];
        new Chart(document.getElementById("activityChart"), {
            type: "bar",
            data: { labels:actLabels, datasets:[{label:'Actions', data:actData, backgroundColor:'#fd7e14'}] },
            options: { responsive:true, scales:{ y:{ beginAtZero:true } }, plugins:{ legend:{ display:false } } }
        });

    })
    .catch(err => console.error("Error fetching stats:", err));

    // Search Filter
    document.getElementById("searchInput").addEventListener("input", function(){
        let query = this.value.toLowerCase();
        document.querySelectorAll("#widgets .widget, #graphs .widget").forEach(el=>{
            el.style.display = el.innerText.toLowerCase().includes(query) ? 'block':'none';
        });
    });

});
</script>

<?php include("../includes/footer.php"); ?>
