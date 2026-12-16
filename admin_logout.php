```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

// REMOVE ADMIN SESSION INFORMATION
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);

// CLEAR ALL SESSION DATA
$_SESSION = [];

// DELETE SESSION COOKIE
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );

}

// DESTROY SESSION
session_destroy();

// REDIRECT TO ADMIN LOGIN
header("Location: admin_login.php");
exit();

?>
```