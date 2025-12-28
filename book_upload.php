<?php
$conn = new mysqli("localhost", "root", "", "melikt");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if(isset($_POST['post'])){
    $title = $_POST['title'];
    $content = $_POST['content'];
    $posted_by = "Manager";

    $stmt = $conn->prepare("INSERT INTO notices (title, content, posted_by) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $content, $posted_by);
    $stmt->execute();
    echo "Notice posted successfully!";
}
?>

<form method="post">
  <label>Title:</label><br>
  <input type="text" name="title" required><br><br>
  <label>Content:</label><br>
  <textarea name="content" rows="5" required></textarea><br><br>
  <button type="submit" name="post">Post Notice</button>
</form>
