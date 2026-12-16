```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// REDIRECT ALREADY LOGGED-IN ADMINS
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = "";
$username = "";

// CREATE CSRF TOKEN
if (
    !isset($_SESSION['admin_login_token']) ||
    !is_string($_SESSION['admin_login_token']) ||
    strlen($_SESSION['admin_login_token']) !== 64
) {
    $_SESSION['admin_login_token'] = bin2hex(random_bytes(32));
}

// RATE LIMIT SETTINGS
$maxAttempts = 5;
$lockoutMinutes = 15;

// IDENTIFY VISITOR
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ipHash = hash('sha256', $ipAddress);

// HANDLE LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFY CSRF TOKEN
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !isset($_SESSION['admin_login_token']) ||
        !is_string($_SESSION['admin_login_token']) ||
        !hash_equals(
            $_SESSION['admin_login_token'],
            $_POST['csrf_token']
        )
    ) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $username = $_POST['username'] ?? "";
        $password = $_POST['password'] ?? "";

        if (!is_string($username) || !is_string($password)) {

            $error = "Please enter your username and password.";

        } else {

            $username = trim($username);

            if (
                $username === "" ||
                strlen($username) > 100 ||
                $password === "" ||
                strlen($password) > 4096
            ) {

                $error = "Please enter your username and password.";

            } else {

                // CHECK FAILED LOGIN ATTEMPTS
                $stmt = $conn->prepare("
                    SELECT COUNT(*) AS attempts
                    FROM admin_login_attempts
                    WHERE ip_hash = ?
                    AND attempted_at >= DATE_SUB(
                        NOW(),
                        INTERVAL ? MINUTE
                    )
                ");

                $stmt->bind_param(
                    "si",
                    $ipHash,
                    $lockoutMinutes
                );

                $stmt->execute();

                $result = $stmt->get_result();
                $attemptData = $result->fetch_assoc();

                $stmt->close();

                $attempts = (int)$attemptData['attempts'];

                if ($attempts >= $maxAttempts) {

                    $error = "Too many login attempts. Please try again after 15 minutes.";

                } else {

                    // FETCH ADMIN
                    $stmt = $conn->prepare("
                        SELECT id, username, password
                        FROM admins
                        WHERE username = ?
                        LIMIT 1
                    ");

                    $stmt->bind_param("s", $username);
                    $stmt->execute();

                    $result = $stmt->get_result();
                    $admin = $result->fetch_assoc();

                    $stmt->close();

                    // VERIFY PASSWORD
                    if (
                        $admin &&
                        password_verify($password, $admin['password'])
                    ) {

                        // CLEAR FAILED ADMIN LOGIN ATTEMPTS
                        $stmt = $conn->prepare("
                            DELETE FROM admin_login_attempts
                            WHERE ip_hash = ?
                        ");

                        $stmt->bind_param("s", $ipHash);
                        $stmt->execute();
                        $stmt->close();

                        // REGENERATE SESSION ID
                        session_regenerate_id(true);

                        // SET ADMIN SESSION
                        $_SESSION['admin_id'] = (int)$admin['id'];

                        $_SESSION['admin_username'] =
                            $admin['username'];

                        // REMOVE LOGIN TOKEN
                        unset($_SESSION['admin_login_token']);

                        // REDIRECT
                        header("Location: admin_dashboard.php");
                        exit();

                    } else {

                        // RECORD FAILED LOGIN
                        $stmt = $conn->prepare("
                            INSERT INTO admin_login_attempts (ip_hash)
                            VALUES (?)
                        ");

                        $stmt->bind_param("s", $ipHash);
                        $stmt->execute();
                        $stmt->close();

                        $error = "Incorrect username or password.";

                    }

                }

            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Login | FashionHub</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #faf8f5;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 450px;
    background: white;
    padding: 50px 40px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.07);
}

.logo {
    text-align: center;
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 10px;
}

.logo span {
    color: #a58b67;
}

.subtitle {
    text-align: center;
    color: #888;
    font-size: 13px;
    letter-spacing: 2px;
    margin-bottom: 35px;
}

.login-container h2 {
    font-family: 'Playfair Display', serif;
    text-align: center;
    font-size: 27px;
    margin-bottom: 25px;
}

label {
    display: block;
    font-size: 13px;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #ddd;
    margin-bottom: 22px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #a58b67;
}

button {
    width: 100%;
    padding: 15px;
    background: #171717;
    color: white;
    border: none;
    font-family: inherit;
    font-size: 13px;
    letter-spacing: 2px;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background: #a58b67;
}

.error {
    background: #fff0f0;
    color: #b00020;
    padding: 12px;
    font-size: 13px;
    margin-bottom: 20px;
    text-align: center;
}

.back-link {
    display: block;
    text-align: center;
    margin-top: 25px;
    color: #777;
    text-decoration: none;
    font-size: 13px;
}

.back-link:hover {
    color: #a58b67;
}

@media (max-width: 480px) {
    .login-container {
        padding: 35px 25px;
    }
}

</style>

</head>

<body>

<div class="login-container">

    <div class="logo">
        FASHION<span>HUB.</span>
    </div>

    <p class="subtitle">
        ADMINISTRATION PANEL
    </p>

    <h2>Welcome Back</h2>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="admin_login.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['admin_login_token']) ?>"
        >

        <label for="username">
            Admin Username
        </label>

        <input
            type="text"
            id="username"
            name="username"
            placeholder="Enter your username"
            value="<?= e($username) ?>"
            maxlength="100"
            autocomplete="username"
            required
        >

        <label for="password">
            Admin Password
        </label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter your password"
            autocomplete="current-password"
            required
        >

        <button type="submit">
            LOGIN TO ADMIN PANEL
        </button>

    </form>

    <a href="index.php" class="back-link">
        &larr; Back to FashionHub
    </a>

</div>

</body>
</html>
```