<?php
session_start();
$host = "localhost";
$user = "root";
$pass = "";
$db = "mini_facebook";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);

    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['dob'] = $user['dob'];
        $_SESSION['gender'] = $user['gender'];
        $user_id = $user['id'];
        $full_name = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['full_name'] = $full_name;
        
    
        // Sync to MongoDB
        file_get_contents("http://localhost:5000/api/sync-user?userId=$user_id&name=" . urlencode($full_name));
    
        echo "<script>alert('Login successful!'); window.location.href='home.php';</script>";
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login | Mini Facebook</title>
    <style>
        body {
            background: #f0f2f5;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            width: 350px;
            box-shadow: 0 0 10px #ccc;
            text-align: center;
        }
        .login-box h2 {
            color: #1877f2;
            margin-bottom: 20px;
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            font-size: 16px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #1877f2;
            color: white;
            border: none;
            font-size: 16px;
            margin-top: 10px;
            border-radius: 5px;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
    <form method="POST" class="login-box">
        <h2>Log In to Facebook</h2>
        <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>
        <input type="email" name="email" placeholder="Email address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Log In</button>
        <p>Don't have an account? <a href="signup.php">Sign up</a></p>
    </form>
</body>
</html>
