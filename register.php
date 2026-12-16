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
if (empty($_SESSION['register_token'])) {
    $_SESSION['register_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "error";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VERIFY CSRF TOKEN
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['register_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['register_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $name = trim($_POST["name"] ?? "");
        $email = strtolower(trim($_POST["email"] ?? ""));
        $password = $_POST["password"] ?? "";

        // VALIDATE INPUT
        if (
            !is_string($name) ||
            !is_string($email) ||
            !is_string($password) ||
            $name === "" ||
            strlen($name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 255 ||
            strlen($password) < 8 ||
            strlen($password) > 72
        ) {

            $message = "Enter a valid name and email. Password must contain 8–72 characters.";

        } else {

            // CHECK EXISTING EMAIL
            $stmt = $conn->prepare(
                "SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows > 0) {

                $message = "This email is already registered.";

            } else {

                // HASH PASSWORD
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($hashedPassword === false) {

                    $message = "Registration failed. Please try again.";

                } else {

                    // INSERT CUSTOMER
                    try {

                        $insert = $conn->prepare(
                            "INSERT INTO users (name, email, password)
                             VALUES (?, ?, ?)"
                        );

                        $insert->bind_param(
                            "sss",
                            $name,
                            $email,
                            $hashedPassword
                        );

                        $insert->execute();
                        $insert->close();

                        // REMOVE CSRF TOKEN
                        unset($_SESSION['register_token']);

                        // REDIRECT
                        header("Location: login.php?registered=1");
                        exit();

                    } catch (mysqli_sql_exception $e) {

                        if ($e->getCode() === 1062) {

                            $message = "This email is already registered.";

                        } else {

                            error_log("Registration error: " . $e->getMessage());

                            $message = "Registration failed. Please try again.";

                        }

                    }

                }

            }

            $stmt->close();

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create Account | FashionHub</title>

<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="auth-container">

    <div class="auth-box">

        <h1>FASHIONHUB.</h1>

        <p class="auth-subtitle">CREATE YOUR ACCOUNT</p>

        <?php if ($message): ?>

            <p class="auth-message">
                <?php echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="register.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION['register_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <input
                type="text"
                name="name"
                placeholder="Full Name"
                maxlength="100"
                autocomplete="name"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Email Address"
                maxlength="255"
                autocomplete="email"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password (minimum 8 characters)"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >

            <button type="submit">CREATE ACCOUNT</button>

        </form>

        <p class="auth-link">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

        <a href="index.php" class="back-home">Back to Home</a>

    </div>

</div>

</body>
</html>
```