<?php

require_once "db.php"; //  lig-on ug secure nga DB connection file
session_start(); //  gamit session para sa future login state / user session

//  manej sa mensahe pero secure kay walay direct echo sa user input
$message = "";
$alertType = "";
$redirect = "";

//  Function para i-check ang kusog/lig-on nga password
function isStrongPassword($password)
{
    //  pattern: naay uppercase, lowercase, number, symbol ug 8+ ka character
    $pattern = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[\W_]).{8,}$/';
    return preg_match($pattern, $password);
}

//  mo-run lang kung POST request: proteksyon vs manual tamper sa URL
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]); //  tangtang space para malikayan injection tricks
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirm = trim($_POST["confirm"]);

    //  server-side validation (dili magsalig sa HTML form)
    if (empty($username) || empty($email) || empty($password) || empty($confirm)) {
        $message = "All fields are required.";
        $alertType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        //  proteksyon sa invalid/scam email input
        $message = "Invalid email format.";
        $alertType = "error";

    } elseif ($password !== $confirm) {
        //  pugngan mismatched passwords
        $message = "Passwords do not match.";
        $alertType = "error";

    } elseif (!isStrongPassword($password)) {
        //  enforce strong password (kontra brute-force ug password guessing)
        $message = "Password must be at least 8 characters long, with uppercase, lowercase, number, and special character.";
        $alertType = "error";

    } else {
        //  prepared statement = proteksyon kontra SQL injection
        $stmt = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result(); //  safe nga pamaagi para i-check kung naay existing

        if ($stmt->num_rows > 0) {
            //  avoid duplicate accounts
            $message = "Username or email already exists.";
            $alertType = "error";

        } else {
            //  hash password gamit BCRYPT (dili insecure nga md5)
            $hashed = password_hash($password, PASSWORD_BCRYPT);

            //  prepared statement gihapon para seguro gibuhat
            $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashed);

            if ($stmt->execute()) {
                //  sakto og limpyo nga success handling + redirect
                $message = " Registration successful! You can now log in.";
                $alertType = "success";
                $redirect = "login.php";
            } else {
                $message = "❌ Registration failed, please try again.";
                $alertType = "error";
            }
        }
    }
}




?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Register - Disney Portal</title>
  <link rel="stylesheet" href="css/auth.css">
  <!--  Include SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    /*  Show Password Icon */
    .password-wrapper {
      position: relative;
      width: 100%;
    }

    .password-wrapper input {
      width: 100%;
      padding-right: 40px; /* space for the icon */
    }

    .toggle-password {
      position: absolute;
      top: 50%;
      right: 12px;
      transform: translateY(-50%);
      cursor: pointer;
      font-size: 18px;
      color: #888;
      transition: 0.3s;
    }

    .toggle-password:hover {
      color: #2563eb;
    }
  </style>
</head>

<body>
  <div class="container">
    <form class="register-box" method="POST">
      <h2>Create Account</h2>

      <input type="text" name="username" placeholder="Username" required>
      <input type="email" name="email" placeholder="Email" required>

      <!-- 🔹 Password field with toggle -->
      <div class="password-wrapper">
        <input type="password" name="password" id="password" placeholder="Password" required>
        <span class="toggle-password" onclick="togglePassword('password', this)">👁️</span>
      </div>

      <!-- 🔹 Confirm Password with toggle -->
      <div class="password-wrapper">
        <input type="password" name="confirm" id="confirm" placeholder="Confirm Password" required>
        <span class="toggle-password" onclick="togglePassword('confirm', this)">👁️</span>
      </div>

      <button type="submit">Signup</button>

      <div class="login-link">
        Already have an account? <a href="login.php">Login</a>
      </div>
    </form>
  </div>

  <!--  SweetAlert -->
  <?php if (!empty($message)): ?>
  <script>
    Swal.fire({
      icon: '<?php echo $alertType; ?>',
      title: '<?php echo ($alertType === "success") ? "Success!" : "Oops..."; ?>',
      text: '<?php echo $message; ?>',
      showConfirmButton: true,
      background: '#fefefe',
      width: '350px',
      customClass: {
        title: 'swal-title',
        popup: 'swal-popup',
        confirmButton: 'swal-confirm'
      }
    }).then(() => {
      <?php if (!empty($redirect)): ?>
        window.location.href = '<?php echo $redirect; ?>';
      <?php endif; ?>
    });
  </script>

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');

    .swal-popup {
      font-family: 'Poppins', sans-serif;
      border-radius: 12px;
      padding: 10px 15px !important;
    }

    .swal-title {
      font-weight: 600;
      font-size: 1.2rem;
    }

    .swal2-html-container {
      font-size: 0.9rem;
    }

    .swal-confirm {
      font-family: 'Poppins', sans-serif;
      font-weight: 500;
      border-radius: 8px;
      padding: 6px 14px;
      font-size: 0.9rem;
    }
  </style>
  <?php endif; ?>

  <script>
    //  Toggle password visibility
    function togglePassword(id, icon) {
      const input = document.getElementById(id);
      if (input.type === "password") {
        input.type = "text";
        icon.textContent = "🙈";
      } else {
        input.type = "password";
        icon.textContent = "👁️";
      }
    }
  </script>
</body>
</html>
