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

// Get distinct subjects for the grade
$subjects = [];
$subjStmt = $conn->prepare("SELECT DISTINCT subject FROM marks WHERE grade = ?");
$subjStmt->bind_param("s", $selectedGrade);
$subjStmt->execute();
$res = $subjStmt->get_result();
while ($row = $res->fetch_assoc()) {
    $subjects[] = $row['subject'];
}
$subjStmt->close();

// Get distinct row_nums
$row_nums = [];
$rowStmt = $conn->prepare("SELECT DISTINCT row_num FROM marks WHERE grade = ? ORDER BY row_num ASC");
$rowStmt->bind_param("s", $selectedGrade);
$rowStmt->execute();
$res = $rowStmt->get_result();
while ($row = $res->fetch_assoc()) {
    $row_nums[] = $row['row_num'];
}
$rowStmt->close();

// For each row_num, get fullname (take first one)
// For each row_num, get fullname from students table
$students = [];
foreach ($row_nums as $row_num) {
    $nameStmt = $conn->prepare("SELECT fullname FROM students WHERE grade = ? ORDER BY id ASC LIMIT 1 OFFSET ?");
    $offset = $row_num - 1; // row_num starts at 1
    $nameStmt->bind_param("si", $selectedGrade, $offset);
    $nameStmt->execute();
    $res = $nameStmt->get_result();
    $row = $res->fetch_assoc();
    $students[$row_num] = $row ? $row['fullname'] : '';
    $nameStmt->close();
}

// Get marks
$marks_data = [];
foreach ($row_nums as $row_num) {
    foreach ($subjects as $subj) {
        $markStmt = $conn->prepare("SELECT total FROM marks WHERE grade = ? AND row_num = ? AND subject = ?");
        $markStmt->bind_param("sis", $selectedGrade, $row_num, $subj);
        $markStmt->execute();
        $res = $markStmt->get_result();
        $row = $res->fetch_assoc();
        $marks_data[$row_num][$subj] = $row ? $row['total'] : '';
        $markStmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <script src="https://cdn.tailwindcss.com"></script>
  <title>View Marks for Grade <?php echo htmlspecialchars($selectedGrade); ?></title>
  <style>
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
    th { background: #004080; color: white; }
  </style>
</head>
<body class="p-4">
  <h1 class="text-2xl font-bold mb-4">Marks for Grade <?php echo htmlspecialchars($selectedGrade); ?></h1>
  <table>
    <thead>
      <tr>
        <th>Row</th>
        <th>Name</th>
        <?php foreach ($subjects as $subj) { ?>
          <th><?php echo htmlspecialchars($subj); ?> Total</th>
        <?php } ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($row_nums as $row_num) { ?>
        <tr>
          <td><?php echo $row_num; ?></td>
          <td><?php echo htmlspecialchars($students[$row_num]); ?></td>
          <?php foreach ($subjects as $subj) { ?>
            <td><?php echo htmlspecialchars($marks_data[$row_num][$subj] ?? ''); ?></td>
          <?php } ?>
        </tr>
      <?php } ?>
    </tbody>
  </table>
  <a href="manager_dashboard.php" class="bg-gray-500 text-white px-4 py-2 rounded mt-4 inline-block">Back to Dashboard</a>
</body>
</html>