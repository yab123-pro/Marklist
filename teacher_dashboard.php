<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['type'] !== 'teacher') {
    header("Location: login.php");
    exit;
}
$grades = $_SESSION['grades'];

// Fetch the teacher's face image
$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$stmt = $conn->prepare("SELECT face_image FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($face_image);
$stmt->fetch();
$stmt->close();
$conn->close();

// Set default image if none exists
$face_image = $face_image ?: 'uploads/default.jpg'; // Ensure you have a default.jpg in the uploads folder
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #ffffff;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    .grade-button {
      transition: all 0.3s ease;
    }
    .grade-button:hover {
      transform: translateY(-2px);
    }
    .grade-button:active {
      transform: translateY(0);
    }
  </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-gray-100 min-h-screen font-sans">
  <header class="bg-blue-600 text-white shadow-lg">
    <div class="container mx-auto px-4 py-4 flex justify-between items-center">
      <div>
        <h1 class="text-3xl font-bold">Teacher Dashboard</h1>
        <p class="text-lg mt-1">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
        <p class="text-sm">Subject: <?php echo htmlspecialchars($_SESSION['subject']); ?></p>
      </div>
      <img src="<?php echo htmlspecialchars($face_image); ?>" alt="Teacher Avatar" class="avatar">
    </div>
  </header>
  <main class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-semibold mb-6 text-gray-800">Select Grade to Enter Marks</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
      <?php foreach ($grades as $g) { ?>
        <a href="marklist.php?grade=<?php echo urlencode($g); ?>" 
           class="grade-button bg-blue-500 text-white text-center px-4 py-3 rounded-lg shadow-md hover:bg-blue-600 active:bg-blue-700">
          Grade <?php echo htmlspecialchars($g); ?>
        </a>
      <?php } ?>
    </div>
    <div class="mt-8">
      <a href="logout.php" 
         class="bg-red-500 text-white px-6 py-3 rounded-lg shadow-md hover:bg-red-600 active:bg-red-700">
        Logout
      </a>
    </div>
  </main>
</body>
</html>