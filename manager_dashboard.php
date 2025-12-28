<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] !== 'manager') {
    header("Location: manager_login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch distinct grades
$grades = [];
$res = $conn->query("SELECT DISTINCT grade FROM students ORDER BY grade ASC");
while ($row = $res->fetch_assoc()) {
    $grades[] = $row['grade'];
}

// Fetch student distribution by grade and sex
$class_stats = [];
$sql = "
    SELECT grade,
           SUM(CASE WHEN LOWER(sex)='m' OR LOWER(sex)='male' THEN 1 ELSE 0 END) AS male_count,
           SUM(CASE WHEN LOWER(sex)='f' OR LOWER(sex)='female' THEN 1 ELSE 0 END) AS female_count,
           COUNT(*) AS total
    FROM students
    GROUP BY grade
    ORDER BY grade ASC
";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $class_stats[] = $row;
    }
}
$sql = "
    SELECT l.login_time, l.ip_address, u.full_name 
    FROM teacher_login_logs l
    JOIN users u ON l.teacher_id = u.id
    WHERE l.is_new_device = 1
    ORDER BY l.login_time DESC
    LIMIT 5
";
$result = $conn->query($sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { font-family: "Segoe UI", Arial, sans-serif; background: #f7f9fc; margin: 0; padding: 0; }
header { background: #2c3e50; color: white; padding: 15px 20px; display: flex; align-items: center; justify-content: center; font-size: 1.5em; font-weight: bold; }
header img { height: 50px; margin-right: 15px; }
.container { max-width: 1200px; margin: 30px auto; padding: 20px; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
h2 { color: #2c3e50; margin-bottom: 15px; }
.dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; margin-bottom: 30px; }
.card { background: #fdfdfd; border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; text-align: center; transition: transform 0.2s ease, box-shadow 0.2s ease; }
.card:hover { transform: translateY(-5px); box-shadow: 0 6px 15px rgba(0,0,0,0.15); }
button, a.btn { background: #3498db; color: white; padding: 10px 16px; border: none; border-radius: 6px; text-decoration: none; cursor: pointer; transition: background 0.2s ease; display: inline-block; }
button:hover, a.btn:hover { background: #2980b9; }
.logout { background: #e74c3c; }
.logout:hover { background: #c0392b; }
table { border-collapse: collapse; width: 100%; margin-bottom: 30px; }
th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
th { background: #3498db; color: white; }



</style>
</head>
<body>

<header>
  <img src="mel.png" alt="School Logo">
  Manager Dashboard
</header>
<div class="card" style="margin:20px; padding:15px; border:1px solid #ddd; border-radius:10px;">
  <h3>🔔 New Device Logins</h3>
  <ul>
    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <li>
              <b><?php echo $row['full_name']; ?></b> logged in from a new device  
              (IP: <?php echo $row['ip_address']; ?>)  
              at <?php echo $row['login_time']; ?>
            </li>
        <?php endwhile; ?>
    <?php else: ?>
        <li>No new device logins.</li>
    <?php endif; ?>
  </ul>
</div>

<div class="container">
<h2>Select Grade</h2>
<form id="gradeForm">
  <label for="grade">Choose Grade:</label>
  <div class="custom-select-wrapper">
    <select id="grade" name="grade" required>
      <option value="">-- Select Grade --</option>
      <?php foreach ($grades as $g): ?>
        <option value="<?php echo htmlspecialchars($g); ?>"><?php echo htmlspecialchars($g); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</form>

<style>
/* Custom select styling */
.custom-select-wrapper {
  position: relative;
  max-width: 300px;
  width: 100%;
}

.custom-select-wrapper select {
  appearance: none; /* remove default style */
  -webkit-appearance: none;
  -moz-appearance: none;
  width: 100%;
  padding: 12px 20px;
  border-radius: 8px;
  border: 1px solid #3498db;
  font-size: 1em;
  cursor: pointer;
  background: white url('data:image/svg+xml;utf8,<svg fill="%233498db" height="12" viewBox="0 0 24 24" width="12" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>') no-repeat right 10px center;
  background-size: 12px;
  transition: border 0.2s ease, box-shadow 0.2s ease;
}

.custom-select-wrapper select:focus {
  border-color: #2980b9;
  box-shadow: 0 0 6px rgba(41, 128, 185, 0.5);
  outline: none;
}

.custom-select-wrapper select option {
  padding: 10px;
  font-size: 0.95em;
}
</style>


  
  <canvas id="genderChart" style="max-width: 800px; margin: auto;"></canvas>

  <h2>Quick Actions</h2>
  <div class="dashboard-grid">
    <div class="card">
      <h3>Print Roster</h3>
      <p>Generate and print student report cards.</p>
      <a href="#" id="printRosterBtn" class="btn">Print Roster</a>
    </div>
    <div class="card">
      <h3>Check Marks</h3>
      <p>View and verify students’ marks across subjects.</p>
      <a href="#" id="checkMarksBtn" class="btn">Check Marks</a>
    </div>
    <div class="card">
      <h3>Logout</h3>
      <p>Securely end your session.</p>
      <a href="logout.php" class="btn logout">Logout</a>
    </div>
  </div>
</div>
<h2>Student Distribution by Grade</h2>
  <table>
    <thead>
      <tr>
        <th>Grade</th>
        <th>Male</th>
        <th>Female</th>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($class_stats)): ?>
        <?php foreach ($class_stats as $stat): ?>
          <tr>
            <td><?php echo htmlspecialchars($stat['grade']); ?></td>
            <td><?php echo $stat['male_count']; ?></td>
            <td><?php echo $stat['female_count']; ?></td>
            <td><?php echo $stat['total']; ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="4">No student data found</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

<script>
  const gradeSelect = document.getElementById("grade");
  const printBtn = document.getElementById("printRosterBtn");
  const checkBtn = document.getElementById("checkMarksBtn");

  function getGradeLink(base) {
    const grade = gradeSelect.value;
    if (!grade) {
      alert("Please select a grade first!");
      return "#";
    }
    return base + "?grade=" + grade;
  }

  printBtn.addEventListener("click", (e) => {
    e.preventDefault();
    window.location.href = getGradeLink("print_roster.php");
  });

  checkBtn.addEventListener("click", (e) => {
    e.preventDefault();
    window.location.href = getGradeLink("view_marks.php");
  });

  // Prepare data for chart
  const grades = <?php echo json_encode(array_column($class_stats, 'grade')); ?>;
  const maleCounts = <?php echo json_encode(array_column($class_stats, 'male_count')); ?>;
  const femaleCounts = <?php echo json_encode(array_column($class_stats, 'female_count')); ?>;

  const ctx = document.getElementById('genderChart').getContext('2d');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: grades,
      datasets: [
        { label: 'Male', data: maleCounts, backgroundColor: 'rgba(54, 162, 235, 0.7)' },
        { label: 'Female', data: femaleCounts, backgroundColor: 'rgba(255, 99, 132, 0.7)' }
      ]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'top' }, title: { display: true, text: 'Male vs Female Students per Grade' } },
      scales: { y: { beginAtZero: true, precision: 0 } }
    }
  });
  const toggleBtn = document.getElementById('themeToggle');
toggleBtn.addEventListener('click', () => {
    document.body.classList.toggle('dark');
    toggleBtn.textContent = document.body.classList.contains('dark') ? '☀️' : '🌙';
});
</script>

</body>
</html>
