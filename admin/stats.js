fetch("stats.php")
  .then(res => res.json())
  .then(data => {

    // === 1) Employees by Department ===
    new Chart(document.getElementById("empChart"), {
      type: "pie",
      data: {
        labels: data.departments || ['No Department'],
        datasets: [{
          label: 'Employees',
          data: data.empCount || [0],
          backgroundColor: ['#007bff','#28a745','#ffc107','#dc3545','#6c757d']
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
      }
    });

    // === 2) New Employees by Month ===
    new Chart(document.getElementById("newEmpChart"), {
      type: "bar",
      data: {
        labels: (data.months || [new Date().getMonth()+1]).map(m => `Month ${m}`),
        datasets: [{
          label: 'New Employees',
          data: data.newEmp || [0],
          backgroundColor: '#17a2b8'
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });

    // === 3) Salary Expense by Month ===
    new Chart(document.getElementById("salaryChart"), {
      type: "line",
      data: {
        labels: (data.salaryMonth || [new Date().getMonth()+1]).map(m => `Month ${m}`),
        datasets: [{
          label: 'Salary Expense',
          data: data.salaryTotal || [0],
          borderColor: '#ff5733',
          backgroundColor: 'rgba(255,87,51,0.2)',
          fill: true,
          tension: 0.3
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: { y: { beginAtZero: true } }
      }
    });

    // === 4) Projects Overview ===
    new Chart(document.getElementById("projectChart"), {
      type: "doughnut",
      data: {
        labels: data.projLabels || ['No Projects'],
        datasets: [{
          data: data.projData || [0],
          backgroundColor: ['#007bff','#28a745','#ffc107','#dc3545']
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
      }
    });

    // === 5) VIP Manager Activity ===
    new Chart(document.getElementById("vipChart"), {
      type: "bar",
      data: {
        labels: data.vipLabels || ['No Data'],
        datasets: [{
          label: 'VIP Contacts',
          data: data.vipData || [0],
          backgroundColor: '#6f42c1'
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });

    // === 6) Recent Activity ===
    let actCount = {};
    (data.activities || []).forEach(a => actCount[a.username] = (actCount[a.username] || 0) + 1);
    new Chart(document.getElementById("activityChart"), {
      type: "bar",
      data: {
        labels: Object.keys(actCount).length ? Object.keys(actCount) : ['No Activity'],
        datasets: [{
          label: 'Actions',
          data: Object.values(actCount).length ? Object.values(actCount) : [0],
          backgroundColor: '#fd7e14'
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });

    // === 7) Update Widget Counts ===
    document.getElementById("empCount").innerText = (data.empCount || [0]).reduce((a,b)=>a+b,0);
    document.getElementById("mgrCount").innerText = data.mgrCount || 0;
    document.getElementById("totalUsers").innerText = data.usersCount || 0;
    document.getElementById("deptCount").innerText = data.deptCount || 0;
    document.getElementById("totalEmpDept").innerText = (data.empCount || [0]).reduce((a,b)=>a+b,0);
    document.getElementById("totalNewEmp").innerText = (data.newEmp || [0]).reduce((a,b)=>a+b,0);
    document.getElementById("totalSalary").innerText = (data.salaryTotal || [0]).reduce((a,b)=>a+b,0);
    document.getElementById("totalProjects").innerText = (data.projData || [0]).reduce((a,b)=>a+b,0);
    document.getElementById("totalVIP").innerText = (data.vipData || [0]).reduce((a,b)=>a+b,0);

  })
  .catch(err => console.error("Error fetching stats:", err));
