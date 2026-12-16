```php
<?php

// ENABLE STRICT SESSION MODE
ini_set('session.use_strict_mode', '1');

// USE COOKIES ONLY
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

// PREVENT SESSION ID IN URLS
ini_set('session.use_cookies', '1');

// DETECT HTTPS
$isHttps = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

// CONFIGURE SESSION COOKIE
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// START SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>
```