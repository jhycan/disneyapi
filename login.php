<?php
require_once "db.php";
session_start();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if (empty($username) || empty($password)) {
        $message = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username=? OR email=? LIMIT 1");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $db_username, $hashed);
            $stmt->fetch();

            if (password_verify($password, $hashed)) {
                $_SESSION["user_id"] = $id;
                $_SESSION["username"] = $db_username;
                header("Location: index.php");
                exit;
            } else {
                $message = "Incorrect email or password.";
            }
        } else {
            $message = "No account found.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - Disney Portal</title>
 <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="container">
  <form class="login-box" method="POST">
    <h2>Welcome</h2>
    <?php if ($message): ?>
      <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <input type="text" name="username" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>

    <button type="submit">Login</button>
  
    <div class="register-link">
      Don’t have an account? <a href="signup.php">signup</a>
    </div>
  </form>
  </div>
</body>
</html>
