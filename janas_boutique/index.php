<?php
session_start();
require 'db.php';

// If already logged in, redirect to the right dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') { header("Location: admin.php"); }
    else { header("Location: shop.php"); }
    exit();
}

$message = "";

// Handle Registration
if (isset($_POST['register'])) {
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $email = $_POST['email'];
    $pass = $_POST['password']; // In a real system, use password_hash()

    // Check if email exists
    $check = $conn->query("SELECT email FROM customer WHERE email = '$email' UNION SELECT email FROM admin WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $message = "<div class='error'>Email already registered!</div>";
    } else {
        // Use the Stored Procedure we created!
        $stmt = $conn->prepare("CALL sp_register_customer(?, ?, ?, ?)");
        $stmt->bind_param("ssss", $fname, $lname, $email, $pass);
        if ($stmt->execute()) {
            $message = "<div class='success'>Account created! You can now log in.</div>";
        } else {
            $message = "<div class='error'>Error creating account.</div>";
        }
    }
}

// Handle Login
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    // Check Admin table first
    $stmt = $conn->prepare("SELECT adminID as id, firstName, password FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if ($pass === $row['password']) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = 'admin';
            $_SESSION['name'] = $row['firstName'];
            header("Location: admin.php");
            exit();
        }
    }

    // Check Customer table if not admin
    $stmt = $conn->prepare("SELECT custID as id, firstName, password FROM customer WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if ($pass === $row['password']) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = 'customer';
            $_SESSION['name'] = $row['firstName'];
            header("Location: shop.php");
            exit();
        }
    }

    $message = "<div class='error'>Invalid email or password!</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Jana's Boutique - Login</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fdf5e6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; color: #333; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #4a6b7c; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        button:hover { background: #36515e; }
        .toggle { text-align: center; margin-top: 15px; font-size: 14px; }
        .toggle a { color: #4a6b7c; cursor: pointer; text-decoration: underline; }
        .error { color: red; text-align: center; margin-bottom: 10px; font-size: 14px; }
        .success { color: green; text-align: center; margin-bottom: 10px; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <?= $message ?>
    
    <!-- LOGIN FORM -->
    <div id="loginForm">
        <h2>Sign In</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">LOGIN</button>
        </form>
        <div class="toggle">Don't have an account? <a onclick="toggleForms()">Register here</a></div>
    </div>

    <!-- REGISTER FORM -->
    <div id="registerForm" style="display: none;">
        <h2>Create an Account</h2>
        <form method="POST">
            <input type="text" name="fname" placeholder="First Name" required>
            <input type="text" name="lname" placeholder="Last Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="register">CREATE ACCOUNT</button>
        </form>
        <div class="toggle">Already have an account? <a onclick="toggleForms()">Login here</a></div>
    </div>
</div>

<script>
    function toggleForms() {
        var login = document.getElementById('loginForm');
        var reg = document.getElementById('registerForm');
        if (login.style.display === 'none') {
            login.style.display = 'block';
            reg.style.display = 'none';
        } else {
            login.style.display = 'none';
            reg.style.display = 'block';
        }
    }
</script>

</body>
</html>