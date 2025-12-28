<?php
$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Create users table
$createUsers = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    sex ENUM('male', 'female') NOT NULL,
    subject VARCHAR(50) NOT NULL,
    face_image VARCHAR(255),
    type ENUM('teacher', 'manager') DEFAULT 'teacher'
)";
$conn->query($createUsers);

// Create teacher_grades table
$createGrades = "CREATE TABLE IF NOT EXISTS teacher_grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    grade VARCHAR(10) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";
$conn->query($createGrades);

// Create marks table
$createMarks = "CREATE TABLE IF NOT EXISTS marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    row_num INT NOT NULL,
    fullname VARCHAR(100),
    mark5 DECIMAL(5,2),
    mark52 DECIMAL(5,2),
    mark10 DECIMAL(5,2),
    mark102 DECIMAL(5,2),
    mark20 DECIMAL(5,2),
    mark50 DECIMAL(5,2),
    total DECIMAL(5,2),
    grade VARCHAR(10),
    user_id INT,
    subject VARCHAR(50),
    UNIQUE KEY unique_row (row_num, grade, subject)
)";
$conn->query($createMarks);

// Insert default manager if not exists
$managerUsername = 'manager';
$managerPassword = password_hash('password', PASSWORD_DEFAULT);
$checkManager = $conn->prepare("SELECT id FROM users WHERE username = ?");
$checkManager->bind_param("s", $managerUsername);
$checkManager->execute();
$checkManager->store_result();
if ($checkManager->num_rows == 0) {
    $insertManager = $conn->prepare("INSERT INTO users (username, password, full_name, age, sex, subject, type) VALUES (?, ?, 'Manager', 0, 'male', '', 'manager')");
    $insertManager->bind_param("ss", $managerUsername, $managerPassword);
    $insertManager->execute();
    $insertManager->close();
}
$checkManager->close();

$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    $full_name = trim($_POST['full_name']);
    $age = intval($_POST['age']);
    $sex = $_POST['sex'];
    $subject = trim($_POST['subject']);
    $grades = $_POST['grades'] ?? [];
    $face_image_base64 = $_POST['face_image'] ?? '';

    if (empty($username) || empty($_POST['password']) || empty($full_name) || $age <= 0 || empty($sex) || empty($subject) || empty($grades) || empty($face_image_base64)) {
        $message = "<p style='color:red'>All fields are required.</p>";
    } else {
        // Check if username already exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $checkStmt->bind_param("s", $username);
        $checkStmt->execute();
        $checkStmt->store_result();
        if ($checkStmt->num_rows > 0) {
            $message = "<p style='color:red'>Username '$username' already exists. Please choose a different username.</p>";
            $checkStmt->close();
        } else {
            $checkStmt->close();
            $insertUser = $conn->prepare("INSERT INTO users (username, password, full_name, age, sex, subject, face_image, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'teacher')");
            $temp_face = '';
            $insertUser->bind_param("sssisss", $username, $password, $full_name, $age, $sex, $subject, $temp_face);
            try {
                if ($insertUser->execute()) {
                    $user_id = $insertUser->insert_id;

                    // Save face image
                    @mkdir('uploads', 0777, true);
                    $face_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $face_image_base64));
                    $face_path = 'uploads/' . $user_id . '.jpg';
                    file_put_contents($face_path, $face_data);

                    // Update face_image
                    $updateFace = $conn->prepare("UPDATE users SET face_image = ? WHERE id = ?");
                    $updateFace->bind_param("si", $face_path, $user_id);
                    $updateFace->execute();
                    $updateFace->close();

                    // Insert grades
                    $insertGrade = $conn->prepare("INSERT INTO teacher_grades (user_id, grade) VALUES (?, ?)");
                    foreach ($grades as $grade) {
                        $insertGrade->bind_param("is", $user_id, $grade);
                        $insertGrade->execute();
                    }
                    $insertGrade->close();

                    header("Location: login.php");
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                $message = "<p style='color:red'>Error: Username '$username' already exists or another issue occurred. Please try again.</p>";
            }
            $insertUser->close();
        }
    }
}
$all_grades = [
    'KG-1 A', 'KG-1 B', 'KG-1 C',
    'KG-2 A', 'KG-2 B', 'KG-2 C',
    'KG-3 A', 'KG-3 B', 'KG-3 C',
];

// Add Grade 1 and 2 with sections A and B
$all_grades[] = 'Grade 1 A';
$all_grades[] = 'Grade 1 B';
$all_grades[] = 'Grade 2 A';
$all_grades[] = 'Grade 2 B';

// Add Grade 3 to 12 without sections
for ($i = 3; $i <= 10; $i++) {
    $all_grades[] = "Grade $i";
}
$all_grades[] = ' 11 Natural';
$all_grades[] = ' 11 Social';

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Registration</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
  <div class="container mx-auto p-4 max-w-md">
    <h1 class="text-2xl font-bold mb-4">Teacher Registration</h1>
    <form method="POST" action="">
      <label class="block mb-2">Username:</label>
      <input type="text" name="username" class="w-full p-2 border mb-4" required>

      <label class="block mb-2">Password:</label>
      <input type="password" name="password" class="w-full p-2 border mb-4" required>

      <label class="block mb-2">Full Name:</label>
      <input type="text" name="full_name" class="w-full p-2 border mb-4" required>

      <label class="block mb-2">Age:</label>
      <input type="number" name="age" class="w-full p-2 border mb-4" required>

      <label class="block mb-2">Sex:</label>
      <select name="sex" class="w-full p-2 border mb-4" required>
        <option value="male">Male</option>
        <option value="female">Female</option>
      </select>

      <label class="block mb-2">Subject:</label>
      <input type="text" name="subject" class="w-full p-2 border mb-4" required>

      <label class="block mb-3 text-lg font-semibold text-gray-700">Grades (select multiple):</label>
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
  <?php foreach ($all_grades as $g) { ?>
    <div class="flex items-center p-2 bg-white border rounded-lg shadow-sm hover:bg-blue-50 transition cursor-pointer">
      <input 
        type="checkbox" 
        name="grades[]" 
        value="<?php echo $g; ?>" 
        id="grade_<?php echo $g; ?>" 
        class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
      >
      <label for="grade_<?php echo $g; ?>" class="ml-2 text-sm font-medium text-gray-700">
        <?php echo $g; ?>
      </label>
    </div>
  <?php } ?>
</div>


      <label class="block mb-2">Capture Face:</label>
      <video id="video" width="320" height="240" autoplay class="mb-2"></video>
      <button type="button" id="capture" class="bg-blue-500 text-white px-4 py-2 rounded mb-4">Capture</button>
      <canvas id="canvas" width="320" height="240" style="display:none;"></canvas>
      <input type="hidden" name="face_image" id="face_image">

      <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded">Submit</button>
    </form>
    <?php echo $message; ?>
    <p class="mt-4">Already registered? <a href="login.php" class="text-blue-500">Login</a></p>
  </div>

  <script>
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const capture = document.getElementById('capture');
    const faceImage = document.getElementById('face_image');

    navigator.mediaDevices.getUserMedia({ video: true })
      .then(stream => {
        video.srcObject = stream;
      })
      .catch(error => {
        console.error(error);
      });

    capture.addEventListener('click', () => {
      canvas.getContext('2d').drawImage(video, 0, 0, 320, 240);
      faceImage.value = canvas.toDataURL('image/jpeg');
    });
  </script>
</body>
</html>