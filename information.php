<?php
$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$result = $conn->query("SELECT * FROM notices ORDER BY posted_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>School Information</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f4f4f4; color: #333; padding: 2rem; }
    h1 { text-align: center; color: #4a69bd; margin-bottom: 2rem; }
    .notice { background: #fff; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
    .notice h3 { margin-bottom: 0.5rem; color: #4a69bd; }
    .notice p { line-height: 1.6; }
    .notice small { display:block; margin-top:0.5rem; color:#777; }
  </style>
</head>
<body>

<h1>School Information / Notice Board</h1>

<?php
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo '<div class="notice">';
        echo '<h3>' . htmlspecialchars($row['title']) . '</h3>';
        echo '<p>' . nl2br(htmlspecialchars($row['content'])) . '</p>';
        echo '<small>Posted by ' . htmlspecialchars($row['posted_by']) . ' on ' . $row['posted_at'] . '</small>';
        echo '</div>';
    }
} else {
    echo '<p>No notices posted yet.</p>';
}
?>

</body>
</html>
