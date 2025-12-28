<?php
// ✅ Secure Session Settings
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    
    'secure' => true,     // only over HTTPS
    'httponly' => true,   // not accessible via JS
    'samesite' => 'Strict'
]);

session_start();

// ✅ Generate CSRF Token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // ✅ CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("<p style='color:red'>Invalid CSRF token.</p>");
    }

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $message = "<p class='text-red-500'>Username and password are required.</p>";
    } else {
        $stmt = $conn->prepare("SELECT id, password, full_name, type FROM users WHERE username = ?");
        if ($stmt) {
            $stmt->bind_param("s", $username);
            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows === 1) {
                    $stmt->bind_result($user_id, $db_password, $full_name, $type);
                    $stmt->fetch();

                    // ✅ Check password (plain-text fallback, but recommend hashing later)
                    if ($password === $db_password) {
                        if ($type === 'manager') {
                            session_regenerate_id(true); // ✅ Prevent session fixation
                            $_SESSION['user_id'] = $user_id;
                            $_SESSION['full_name'] = htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8');
                            $_SESSION['type'] = $type;
                            header("Location: manager_dashboard.php");
                            exit;
                        } else {
                            $message = "<p class='text-red-500'>This is manager login. Use teacher login.</p>";
                        }
                    } else {
                        $message = "<p class='text-red-500'>Invalid password.</p>";
                    }
                } else {
                    $message = "<p class='text-red-500'>Invalid username.</p>";
                }
            } else {
                $message = "<p class='text-red-500'>Database query failed.</p>";
            }
            $stmt->close();
        } else {
            $message = "<p class='text-red-500'>Database error.</p>";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-r from-blue-100 to-blue-200 font-sans min-h-screen flex items-center justify-center">
  <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md">
    <h1 class="text-3xl font-bold mb-6 text-center text-blue-600">🔐 Manager Login</h1>
    
    <form method="POST" action="" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

      <div>
        <label class="block mb-1 text-gray-700">Username</label>
        <input type="text" name="username" class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-400" required>
      </div>

      <div>
        <label class="block mb-1 text-gray-700">Password</label>
        <input type="password" name="password" class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-400" required>
      </div>

      <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-3 rounded-lg font-semibold shadow-md">
        Login
      </button>
    </form>

    <div class="mt-4 text-center">
      <?php echo $message; ?>
    </div>

    <p class="mt-6 text-center text-gray-600">Teacher? 
      <a href="login.php" class="text-blue-600 hover:underline">Go to Teacher Login</a>
    </p>
  </div>
</body>
</html>
