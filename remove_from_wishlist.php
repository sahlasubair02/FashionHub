```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// CHECK CUSTOMER LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ALLOW POST REQUEST ONLY
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: wishlist.php");
    exit();
}

// VERIFY CSRF TOKEN
if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    empty($_SESSION['wishlist_token']) ||
    !is_string($_SESSION['wishlist_token']) ||
    !hash_equals(
        $_SESSION['wishlist_token'],
        $_POST['csrf_token']
    )
) {
    http_response_code(403);
    exit("Invalid request. Please refresh the page and try again.");
}

// VALIDATE PRODUCT ID
$product_id = filter_input(
    INPUT_POST,
    'product_id',
    FILTER_VALIDATE_INT
);

if (!$product_id || $product_id < 1) {
    header("Location: wishlist.php");
    exit();
}

// GET CUSTOMER ID
$user_id = (int)$_SESSION['user_id'];

// REMOVE PRODUCT FROM WISHLIST
$stmt = $conn->prepare("
    DELETE FROM wishlist
    WHERE user_id = ?
    AND product_id = ?
");

$stmt->bind_param("ii", $user_id, $product_id);

$stmt->execute();

// CLOSE DATABASE CONNECTION
$stmt->close();

$conn->close();

// REDIRECT TO WISHLIST
header("Location: wishlist.php?removed=1");
exit();

?>
```