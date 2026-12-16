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

$user_id = (int)$_SESSION['user_id'];

// ALLOW POST REQUEST ONLY
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: shop.php");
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
    header("Location: shop.php");
    exit();
}

// VERIFY PRODUCT EXISTS
$stmt = $conn->prepare("
    SELECT id
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();

$stmt->close();

// CHECK PRODUCT EXISTS
if (!$product) {

    $conn->close();

    header("Location: shop.php");
    exit();

}

// INSERT INTO WISHLIST
$stmt = $conn->prepare("
    INSERT IGNORE INTO wishlist (user_id, product_id)
    VALUES (?, ?)
");

$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();

// CHECK INSERT RESULT
$added = ($stmt->affected_rows === 1);

$stmt->close();

$conn->close();

// REDIRECT
if ($added) {

    header(
        "Location: product.php?id=" . $product_id . "&wishlist=added"
    );

    exit();

}

// PRODUCT ALREADY EXISTS IN WISHLIST
header(
    "Location: product.php?id=" . $product_id . "&wishlist=exists"
);

exit();

?>
```