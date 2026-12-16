```php
<?php

// SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

// DATABASE CONNECTION
require_once __DIR__ . "/config/database.php";

// REDIRECT IF ALREADY LOGGED IN
if (isset($_SESSION['user_id'])) {
    header("Location: account.php");
    exit();
}

// CREATE CSRF TOKEN
if (empty($_SESSION['login_token'])) {
    $_SESSION['login_token'] = bin2hex(random_bytes(32));
}

$message = "";

if (isset($_GET["registered"])) {
    $message = "Account created successfully! Please log in.";
}

// IDENTIFY VISITOR
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ipHash = hash('sha256', $ipAddress);

// RATE LIMIT SETTINGS
$maxAttempts = 5;
$lockoutMinutes = 15;

// PROCESS LOGIN
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VERIFY CSRF TOKEN
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['login_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['login_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        // CHECK FAILED LOGIN ATTEMPTS
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS attempts
            FROM login_attempts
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

            $message = "Too many login attempts. Please try again after 15 minutes.";

        } else {

            $email = strtolower(trim($_POST["email"] ?? ""));
            $password = $_POST["password"] ?? "";

            if (
                !is_string($email) ||
                !is_string($password) ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                $password === "" ||
                strlen($password) > 4096
            ) {

                $message = "Invalid email or password.";

            } else {

                // FETCH CUSTOMER
                $stmt = $conn->prepare("
                    SELECT id, name, password
                    FROM users
                    WHERE LOWER(email) = ?
                    LIMIT 1
                ");

                $stmt->bind_param("s", $email);
                $stmt->execute();

                $result = $stmt->get_result();
                $user = $result->fetch_assoc();

                $stmt->close();

                if (
                    $user &&
                    password_verify($password, $user["password"])
                ) {

                    // CLEAR FAILED ATTEMPTS
                    $stmt = $conn->prepare("
                        DELETE FROM login_attempts
                        WHERE ip_hash = ?
                    ");

                    $stmt->bind_param("s", $ipHash);
                    $stmt->execute();
                    $stmt->close();

                    // REGENERATE SESSION ID
                    session_regenerate_id(true);

                    // STORE CUSTOMER SESSION
                    $_SESSION["user_id"] = (int)$user["id"];
                    $_SESSION["user_name"] = $user["name"];

                    // REMOVE CSRF TOKEN
                    unset($_SESSION['login_token']);

                    // REDIRECT
                    header("Location: account.php");
                    exit();

                } else {

                    // RECORD FAILED LOGIN
                    $stmt = $conn->prepare("
                        INSERT INTO login_attempts (ip_hash)
                        VALUES (?)
                    ");

                    $stmt->bind_param("s", $ipHash);
                    $stmt->execute();
                    $stmt->close();

                    $message = "Invalid email or password.";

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

<title>Login | FashionHub</title>

<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="auth-container">

    <div class="auth-box">

        <h1>FASHIONHUB.</h1>

        <p class="auth-subtitle">WELCOME BACK</p>

        <?php if ($message): ?>

            <p class="auth-message">
                <?php echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION['login_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <input
                type="email"
                name="email"
                placeholder="Email Address"
                autocomplete="email"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password"
                autocomplete="current-password"
                required
            >

            <button type="submit">LOGIN</button>

        </form>

        <p class="auth-link">
            Don't have an account?
            <a href="register.php">Register</a>
        </p>

        <a href="index.php" class="back-home">Back to Home</a>

    </div>

</div>

</body>
</html>
```