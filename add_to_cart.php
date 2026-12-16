```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// ONLY ALLOW POST REQUESTS
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: shop.php");
    exit();
}

// VERIFY CSRF TOKEN
if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !isset($_SESSION['cart_token']) ||
    !is_string($_SESSION['cart_token']) ||
    !hash_equals($_SESSION['cart_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    die("Invalid security token. Please refresh the page and try again.");
}

// GET AND VALIDATE PRODUCT ID
$product_id = filter_input(
    INPUT_POST,
    'product_id',
    FILTER_VALIDATE_INT
);

// GET FORM DATA
$size = isset($_POST['size']) && is_string($_POST['size'])
    ? trim($_POST['size'])
    : '';

$color = isset($_POST['color']) && is_string($_POST['color'])
    ? trim($_POST['color'])
    : '';

$quantity = filter_var(
    $_POST['quantity'] ?? null,
    FILTER_VALIDATE_INT
);

// ALLOWED OPTIONS
$allowedSizes = ['S', 'M', 'L', 'XL'];

$allowedColors = ['Black', 'Beige', 'White'];

// VALIDATE INPUT
if (
    !$product_id ||
    $product_id < 1 ||
    !in_array($size, $allowedSizes, true) ||
    !in_array($color, $allowedColors, true) ||
    $quantity === false ||
    $quantity === null ||
    $quantity < 1 ||
    $quantity > 10
) {
    http_response_code(400);
    die("Invalid product selection.");
}

// FETCH LATEST PRODUCT INFORMATION
$stmt = $conn->prepare("
    SELECT
        id,
        product_name,
        price,
        image,
        stock
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();

$stmt->close();

// CHECK PRODUCT EXISTS
if (!$product) {
    $conn->close();

    http_response_code(404);
    die("Product not found.");
}

// CHECK PRODUCT STOCK
$availableStock = (int)$product['stock'];

if ($availableStock <= 0) {
    $conn->close();

    die("Sorry! This product is currently out of stock.");
}

// CHECK REQUESTED QUANTITY
if ($quantity > $availableStock) {
    $conn->close();

    die(
        "Sorry! Only " .
        $availableStock .
        " items are currently available."
    );
}

// INITIALIZE CART
if (
    !isset($_SESSION['cart']) ||
    !is_array($_SESSION['cart'])
) {
    $_SESSION['cart'] = [];
}

// CREATE UNIQUE PRODUCT VARIATION KEY
$key = $product_id . "_" . $size . "_" . $color;

// GET CURRENT QUANTITY
$currentQuantity = 0;

if (isset($_SESSION['cart'][$key])) {

    $existingItem = $_SESSION['cart'][$key];

    if (
        !is_array($existingItem) ||
        !isset($existingItem['product_id']) ||
        (int)$existingItem['product_id'] !== $product_id
    ) {
        unset($_SESSION['cart'][$key]);
    } else {

        $currentQuantity = max(
            0,
            (int)($existingItem['quantity'] ?? 0)
        );

    }
}

// CHECK MAXIMUM CART QUANTITY
$newQuantity = $currentQuantity + $quantity;

if ($newQuantity > 10) {
    $conn->close();

    die("Maximum quantity allowed is 10 per product variation.");
}

// CHECK AVAILABLE STOCK
if ($newQuantity > $availableStock) {

    $remainingStock = max(
        0,
        $availableStock - $currentQuantity
    );

    $conn->close();

    die(
        "You already have " .
        $currentQuantity .
        " in your cart. Only " .
        $remainingStock .
        " additional items can be added."
    );
}

// ADD OR UPDATE CART ITEM
$_SESSION['cart'][$key] = [

    'product_id' => (int)$product['id'],

    'name' => $product['product_name'],

    'price' => (float)$product['price'],

    'image' => $product['image'],

    'size' => $size,

    'color' => $color,

    'quantity' => $newQuantity

];

// CLOSE DATABASE CONNECTION
$conn->close();

// REDIRECT TO CART
header("Location: cart.php");
exit();

?>
```