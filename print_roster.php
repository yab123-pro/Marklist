<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] !== 'manager') {
    header("Location: manager_login.php");
    exit;
}

$selectedGrade = $_GET['grade'] ?? '';
if (empty($selectedGrade)) {
    header("Location: manager_dashboard.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get all students for this grade (fullname, age, sex) - ordered by id (this defines row_num)
$ordered_students = [];
$stuStmt = $conn->prepare("SELECT id, fullname, age, sex FROM students WHERE grade = ? ORDER BY id ASC");
$stuStmt->bind_param("s", $selectedGrade);
$stuStmt->execute();
$res = $stuStmt->get_result();
while ($row = $res->fetch_assoc()) {
    $ordered_students[] = $row;
}
$stuStmt->close();

// Get all subjects for this grade from marks table
$subjects = [];
$subjStmt = $conn->prepare("SELECT DISTINCT subject FROM marks WHERE grade = ? ORDER BY subject ASC");
$subjStmt->bind_param("s", $selectedGrade);
$subjStmt->execute();
$res = $subjStmt->get_result();
while ($row = $res->fetch_assoc()) {
    $subjects[] = $row['subject'];
}
$subjStmt->close();

// Build marks_data, totals and averages using row_num = student index (1-based)
$marks_data = [];          // indexed by student_id then subject
$student_totals = [];      // indexed by student_id
$student_averages = [];    // indexed by student_id

$subject_count = count($subjects);

for ($index = 0; $index < count($ordered_students); $index++) {
    $row_num = $index + 1; // row_num used when teacher saved marks
    $stu = $ordered_students[$index];
    $stu_id = $stu['id'];

    $total_sum = 0;

    foreach ($subjects as $subj) {
        // fetch the total for this grade, row_num and subject
        $markStmt = $conn->prepare("SELECT total FROM marks WHERE grade = ? AND row_num = ? AND subject = ? LIMIT 1");
        $markStmt->bind_param("sis", $selectedGrade, $row_num, $subj);
        $markStmt->execute();
        $res = $markStmt->get_result();
        $r = $res->fetch_assoc();
        $mark = $r ? floatval($r['total']) : 0;
        $marks_data[$stu_id][$subj] = $mark;
        $total_sum += $mark;
        $markStmt->close();
    }

    $student_totals[$stu_id] = $total_sum;
    $student_averages[$stu_id] = $subject_count > 0 ? ($total_sum / $subject_count) : 0;
}
$student_ranks = [];
if (!empty($student_averages)) {
    // Sort averages in descending order
    arsort($student_averages);

    $rank = 1;
    $prev_avg = null;
    $same_rank_count = 0;

    foreach ($student_averages as $stu_id => $avg) {
        if ($prev_avg !== null && $avg == $prev_avg) {
            // same average → same rank
            $student_ranks[$stu_id] = $rank;
            $same_rank_count++;
        } else {
            // new average → update rank considering ties
            $rank += $same_rank_count;
            $student_ranks[$stu_id] = $rank;
            $same_rank_count = 1;
        }
        $prev_avg = $avg;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Roster for Grade <?php echo htmlspecialchars($selectedGrade); ?></title>
<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f0f0f5; }
.card { background: white; max-width: 800px; margin: 0 auto 40px auto; border-radius: 8px; padding: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); page-break-inside: avoid; }
.container { display: flex; justify-content: space-between; background: white; padding: 20px; border: 1px solid #ccc; border-radius: 10px; margin-bottom: 20px; }
.left, .right { width: 48%; }
.title { text-align: center; font-weight: bold; margin: 10px 0; }
.school-logo { text-align: center; margin-bottom: 10px; size: 20px; height: 10px; }
.info p { margin: 5px 0; }
.highlight { color: green; font-weight: bold; }
.field-label { font-weight: bold; }
table { width: 100%; border-collapse: collapse; margin-top: 16px; }
th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
thead { background: #e0e0e0; font-weight: bold; }
.remarks textarea { width: 100%; height: 80px; padding: 8px; font-size: 0.95em; border: 1px solid #aaa; border-radius: 4px; resize: vertical; }
.signatures { display: flex; justify-content: space-between; margin-top: 24px; }
.signatures div { width: 48%; }
.signatures p { margin-top: 60px; text-align: center; font-style: italic; }
@media print { .no-print { display: none; } }
</style>
</head>
<body>

<?php foreach ($ordered_students as $index => $stu): 
    $stu_id = $stu['id'];
    // promotion: average >= 50 => promoted (to next grade), otherwise Not Promoted
    $avg = $student_averages[$stu_id] ?? 0;
    $promoted_text = ($subject_count > 0 && $avg >= 50) ? ((int)$selectedGrade + 1) : "Not Promoted";
?>
  <!-- Front -->
  <div class="container card">
    <div class="left">
      <div class="title">Kindergarten | Junior | Primary | Secondary</div>
      <div class="school-logo">
      
      </div>
      <p class="highlight">We are Responsible!</p>
      <div class="info">
        <p><b>Business Address:</b><br>MELIKT Academy Eth. PLC<br>North Shewa, Debre Birhan<br>Kebele 07, Tebassie<br>P.O.Box 47</p>
        <p>Fixed Terminal 01: +251-11-637-6025<br>Fixed Terminal 02: +251-11-637-6026<br>Cell Phone: +251-938-481-928<br>E-mail: <a href="mailto:meliktacademy@gmail.com">meliktacademy@gmail.com</a><br>Telegram: <a href="https://t.me/meliktacademy">t.me/meliktacademy</a></p>
      </div>
    </div>
    <div class="right">
      <div class="title">MELIKT Academy</div>
        <img src="uploads/mel.png" alt="School Logo">
      <h3 style="text-align:center">Student’s Report Card</h3>
      <h4 style="text-align:center">Primary Division</h4>
      <div class="info">
        <p><span class="field-label">Student’s Name:</span> <?php echo htmlspecialchars($stu['fullname']); ?></p>
        <p><span class="field-label">Age:</span> <?php echo htmlspecialchars($stu['age']); ?></p>
        <p><span class="field-label">Sex:</span> <?php echo htmlspecialchars($stu['sex']); ?></p>
        <p><span class="field-label">Grade:</span> <?php echo htmlspecialchars($selectedGrade); ?></p>
        <p><span class="field-label">He/She is promoted to grade:</span> <?php echo htmlspecialchars($promoted_text); ?></p>
        <p><span class="field-label">Academic Year:</span> --</p>
      </div>
    </div>
  </div>

  <!-- Back -->
  <div class="card">
    <h2>Student Report Card</h2>
    <h3>Semester Scores & Remarks</h3>
    <table>
      <thead>
        <tr>
          <th>Subjects | ርዕሶች</th>
          <th>Mark</th>
        </tr>
      </thead>
     <tbody>
  <?php 
  $total_sum = 0;
  foreach ($subjects as $subj): 
      $mark = $marks_data[$stu_id][$subj] ?? 0;
      $total_sum += $mark;
  ?>
  <tr>
    <td><?php echo htmlspecialchars($subj); ?></td>
    <td><?php echo htmlspecialchars($mark); ?></td>
  </tr>
  <?php endforeach; ?>

  <!-- Total row -->
  <tr>
    <td><strong>Total</strong></td>
    <td><strong><?php echo htmlspecialchars($student_totals[$stu_id] ?? $total_sum); ?></strong></td>
  </tr>

  <!-- ጸባይ row (for handwritten input) -->
  <tr>
    <td><strong>ጸባይ</strong></td>
    <td style="height:30px; border-bottom:1px solid #000;"></td>
  </tr>

  <!-- Average row -->
  <tr>
    <td><strong>Average</strong></td>
    <td><strong><?php echo number_format($student_averages[$stu_id] ?? ($subject_count>0 ? $total_sum/$subject_count : 0), 2); ?></strong></td>
  </tr>

  <!-- Rank row -->
  <tr>
    <td><strong>Rank</strong></td>
    <td><strong><?php echo $student_ranks[$stu_id] ?? '-'; ?></strong></td>
  </tr>
</tbody>

    </table>
    <div class="remarks">
      <h3>Remarks | የክፍል መምህር አስተያየት </h3>
      <textarea readonly>--</textarea>
    </div>
    <div class="signatures">
      <div>
        <strong>Homeroom Teacher’s Signature | የክፍል መምህር ፊርማ</strong>
        <p>Signature</p>
      </div>
      <div>
        <strong>Director’s Signature & Stamp | የዳይሬክተር ፊርማ እና ማቅረቢያ</strong>
        <p>Signature & Stamp</p>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<button onclick="window.print()" class="no-print" style="margin:20px; padding:10px 20px; background:blue; color:white; border:none; border-radius:5px;">Print</button>
<a href="manager_dashboard.php" class="no-print" style="margin:20px; padding:10px 20px; background:gray; color:white; display:inline-block; border-radius:5px;">Back to Dashboard</a>

</body>
</html>
