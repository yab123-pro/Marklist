<?php
session_start();
if (!isset($_SESSION['grades']) || $_SESSION['type'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$grades = $_SESSION['grades'];
$selectedGrade = $_GET['grade'] ?? $grades[0];
if (!in_array($selectedGrade, $grades)) {
    header("Location: teacher_dashboard.php");
    exit;
}

$pageTitle = "Mark List of Grade " . $selectedGrade;
$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";
$user_id = $_SESSION['user_id'];
$lastInserted = [];

// ✅ subject fix: fetch subject from users table (not from session)
$subStmt = $conn->prepare("SELECT subject FROM users WHERE id=?");
$subStmt->bind_param("i", $user_id);
$subStmt->execute();
$subStmt->bind_result($subject);
$subStmt->fetch();
$subStmt->close();

// ✅ Fetch marks for THIS teacher ONLY
$stmt = $conn->prepare("SELECT * FROM marks WHERE grade=? AND user_id=? AND subject=? ORDER BY row_num ASC");
$stmt->bind_param("sis", $selectedGrade, $user_id, $subject);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $lastInserted[$row['row_num']] = $row;
}
$stmt->close();

// ✅ Fetch students (shared info)
$students = [];
$studentStmt = $conn->prepare("SELECT id, fullname, age, sex FROM students WHERE grade=? ORDER BY id ASC");
$studentStmt->bind_param("s", $selectedGrade);
$studentStmt->execute();
$resStudents = $studentStmt->get_result();
while ($row = $resStudents->fetch_assoc()) {
    $students[] = $row;
}
$studentStmt->close();

// ✅ Handle Save
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save'])) {
    for ($i=1;$i<=50;$i++){
        $fullname = trim($_POST["fullname_$i"] ?? '');
        $age = intval($_POST["age_$i"] ?? 0);
        $sex = $_POST["sex_$i"] ?? '';
        $mark5 = floatval($_POST["mark5_$i"] ?? 0);
        $mark52 = floatval($_POST["mark52_$i"] ?? 0);
        $mark10 = floatval($_POST["mark10_$i"] ?? 0);
        $mark20 = floatval($_POST["mark20_$i"] ?? 0);
        $mark60 = floatval($_POST["mark60_$i"] ?? 0);
        $total = $mark5+$mark52+$mark10+$mark20+$mark60;

        // ✅ Save student info (shared table)
        if(!empty($fullname)){
            $checkStudent = $conn->prepare("SELECT id FROM students WHERE grade=? AND fullname=?");
            $checkStudent->bind_param("ss",$selectedGrade,$fullname);
            $checkStudent->execute();
            $checkStudent->store_result();
            if($checkStudent->num_rows>0){
                $updateStudent = $conn->prepare("UPDATE students SET age=?, sex=? WHERE grade=? AND fullname=?");
                $updateStudent->bind_param("isss",$age,$sex,$selectedGrade,$fullname);
                $updateStudent->execute();
                $updateStudent->close();
            }else{
                $insertStudent = $conn->prepare("INSERT INTO students (grade, fullname, age, sex) VALUES (?,?,?,?)");
                $insertStudent->bind_param("ssis",$selectedGrade,$fullname,$age,$sex);
                $insertStudent->execute();
                $insertStudent->close();
            }
            $checkStudent->close();
        }

        // ✅ Save marks ONLY for THIS teacher
        $checkMark = $conn->prepare("SELECT id FROM marks WHERE row_num=? AND grade=? AND subject=? AND user_id=?");
        $checkMark->bind_param("issi",$i,$selectedGrade,$subject,$user_id);
        $checkMark->execute();
        $checkMark->store_result();

        if(!empty($fullname) || $mark5>0 || $mark52>0 || $mark10>0 || $mark20>0 || $mark60>0){
            if($checkMark->num_rows>0){
                $updateMark = $conn->prepare("UPDATE marks 
                    SET mark5=?, mark52=?, mark10=?, mark20=?, mark60=?, total=? 
                    WHERE row_num=? AND grade=? AND subject=? AND user_id=?");
                $updateMark->bind_param("dddddiissi",$mark5,$mark52,$mark10,$mark20,$mark60,$total,$i,$selectedGrade,$subject,$user_id);
                $updateMark->execute();
                $updateMark->close();
            }else{
                $insertMark = $conn->prepare("INSERT INTO marks 
                    (row_num, mark5, mark52, mark10, mark20, mark60, total, grade, subject, user_id) 
                    VALUES (?,?,?,?,?,?,?,?,?,?)");
                $insertMark->bind_param("idddddsdsi",
                    $i,$mark5,$mark52,$mark10,$mark20,$mark60,$total,$selectedGrade,$subject,$user_id
                );
                $insertMark->execute();
                $insertMark->close();
            }
        }elseif($checkMark->num_rows>0){
            $deleteMark = $conn->prepare("DELETE FROM marks WHERE row_num=? AND grade=? AND subject=? AND user_id=?");
            $deleteMark->bind_param("issi",$i,$selectedGrade,$subject,$user_id);
            $deleteMark->execute();
            $deleteMark->close();
        }
        $checkMark->close();
    }

    $message="<p style='color:green'>Marks saved successfully!</p>";

    // ✅ Refresh marks
    $stmt = $conn->prepare("SELECT * FROM marks WHERE grade=? AND user_id=? AND subject=? ORDER BY row_num ASC");
    $stmt->bind_param("sis",$selectedGrade,$user_id,$subject);
    $stmt->execute();
    $res = $stmt->get_result();
    $lastInserted=[];
    while($row=$res->fetch_assoc()) $lastInserted[$row['row_num']]=$row;
    $stmt->close();

    // ✅ Refresh students
    $students=[];
    $studentStmt = $conn->prepare("SELECT id, fullname, age, sex FROM students WHERE grade=? ORDER BY id ASC");
    $studentStmt->bind_param("s",$selectedGrade);
    $studentStmt->execute();
    $resStudents=$studentStmt->get_result();
    while($row=$resStudents->fetch_assoc()) $students[]=$row;
    $studentStmt->close();
}

$conn->close();
?>



<!-- ✅ UI unchanged -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $pageTitle; ?> - School Management System</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .marklist-card { background: white; border-radius: 1rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); padding: 2rem; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #e5e7eb; padding: 8px; text-align: center; }
    th { background: #1e3a8a; color: white; position: sticky; top: 0; z-index: 2; }
    .row-header { background: #2563eb; color: white; position: sticky; left: 0; z-index: 1; }
    td input, td select { width: 100%; padding: 4px; border: none; text-align: center; background: transparent; }
    td input:focus, td select:focus { outline: 2px solid #2563eb; }
    .save-button { transition: all 0.3s ease; }
    .save-button:hover { transform: translateY(-1px); }
    .save-button:active { transform: translateY(0); }
    .logo { max-height: 50px; width: auto; }
  </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-gray-100 min-h-screen flex flex-col">
  <header class="bg-blue-600 text-white shadow-lg">
    <div class="container mx-auto px-4 py-4 flex items-center gap-4">
      <img src="mel.png" alt="School Logo" class="logo">
      <h1 class="text-2xl font-bold">School Management System</h1>
    </div>
  </header>
  <main class="container mx-auto px-4 py-8 flex-grow">
    <div class="marklist-card">
      <h2 class="text-2xl font-bold text-gray-800 mb-4"><?php echo $pageTitle; ?></h2>

      <form action="" method="GET" class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">Switch Grade</label>
        <select name="grade" onchange="this.form.submit()" class="input-field w-full max-w-xs p-3 border border-gray-300 rounded-lg">
          <?php foreach ($grades as $g) echo "<option value='" . htmlspecialchars($g) . "' " . ($selectedGrade == $g ? "selected" : "") . ">Grade $g</option>"; ?>
        </select>
      </form>

      <form action="" method="POST">
        <button class="save-button bg-blue-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-600 active:bg-blue-700 mb-4" name="save">Save</button>
        <div class="overflow-x-auto">
          <table>
            <thead>
              <tr>
                <th>Row</th>
                <th>Name</th>
                <th>Age</th>
                <th>Sex</th>
                <th>5%</th>
                <th>5%</th>
                <th>10%</th>
                <th>20%</th>
                <th>60%</th>
                <th>Total</th>
              </tr>
            </thead>
            <tbody>
              <?php for($i=1;$i<=50;$i++){ 
                $student = $students[$i-1] ?? ['fullname'=>'','age'=>'','sex'=>''];
                $marks = $lastInserted[$i] ?? ['mark5'=>'','mark52'=>'','mark10'=>'','mark20'=>'','mark60'=>'','total'=>'0'];
              ?>
              <tr>
                <td class="row-header"><?php echo $i; ?></td>
                <td><input type="text" name="fullname_<?php echo $i; ?>" value="<?php echo htmlspecialchars($student['fullname']); ?>"></td>
                <td><input type="number" name="age_<?php echo $i; ?>" min="3" max="30" value="<?php echo htmlspecialchars($student['age']); ?>"></td>
                <td>
                  <select name="sex_<?php echo $i; ?>">
                    <option value="M" <?php echo ($student['sex']=='M'?'selected':''); ?>>M</option>
                    <option value="F" <?php echo ($student['sex']=='F'?'selected':''); ?>>F</option>
                  </select>
                </td>
                <td><input type="number" name="mark5_<?php echo $i; ?>" min="0" max="5" step="0.01" value="<?php echo htmlspecialchars($marks['mark5']); ?>" onchange="updateTotal(<?php echo $i; ?>)"></td>
                <td><input type="number" name="mark52_<?php echo $i; ?>" min="0" max="5" step="0.01" value="<?php echo htmlspecialchars($marks['mark52']); ?>" onchange="updateTotal(<?php echo $i; ?>)"></td>
                <td><input type="number" name="mark10_<?php echo $i; ?>" min="0" max="10" step="0.01" value="<?php echo htmlspecialchars($marks['mark10']); ?>" onchange="updateTotal(<?php echo $i; ?>)"></td>
                <td><input type="number" name="mark20_<?php echo $i; ?>" min="0" max="20" step="0.01" value="<?php echo htmlspecialchars($marks['mark20']); ?>" onchange="updateTotal(<?php echo $i; ?>)"></td>
                <td><input type="number" name="mark60_<?php echo $i; ?>" min="0" max="60" step="0.01" value="<?php echo htmlspecialchars($marks['mark60']); ?>" onchange="updateTotal(<?php echo $i; ?>)"></td>
                <td><input type="number" name="tot_<?php echo $i; ?>" value="<?php echo htmlspecialchars($marks['total']); ?>" readonly></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </form>

      <?php if($message): ?>
        <div class="mt-4 text-center text-green-600"><?php echo $message; ?></div>
      <?php endif; ?>

      <a href="teacher_dashboard.php" class="bg-gray-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-gray-600 active:bg-gray-700 mt-4 inline-block">Back to Dashboard</a>
    </div>
  </main>

  <script>
    function updateTotal(row){
      const mark5 = parseFloat(document.querySelector(`input[name="mark5_${row}"]`).value)||0;
      const mark52 = parseFloat(document.querySelector(`input[name="mark52_${row}"]`).value)||0;
      const mark10 = parseFloat(document.querySelector(`input[name="mark10_${row}"]`).value)||0;
      const mark20 = parseFloat(document.querySelector(`input[name="mark20_${row}"]`).value)||0;
      const mark60 = parseFloat(document.querySelector(`input[name="mark60_${row}"]`).value)||0;
      const total = mark5+mark52+mark10+mark20+mark60;
      document.querySelector(`input[name="tot_${row}"]`).value = total.toFixed(2);
    }
  </script>
</body>
</html>
