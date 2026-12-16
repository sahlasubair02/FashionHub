```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CUSTOMER LOGIN CHECK
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// CREATE CSRF TOKEN
if (
    !isset($_SESSION['checkout_token']) ||
    !is_string($_SESSION['checkout_token']) ||
    strlen($_SESSION['checkout_token']) !== 64
) {
    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
}

// CHECK CART
if (
    !isset($_SESSION['cart']) ||
    !is_array($_SESSION['cart']) ||
    empty($_SESSION['cart'])
) {
    header("Location: shop.php");
    exit();
}

// FETCH CUSTOMER INFORMATION
$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT name, email
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

// CHECK CUSTOMER EXISTS
if (!$user) {

    $_SESSION = [];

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

    session_destroy();

    header("Location: login.php");
    exit();
}

// VERIFY CART AND STOCK
$stockErrors = [];

$validCheckout = true;

$total = 0;

$checkoutItems = [];

foreach ($_SESSION['cart'] as $key => $item) {

    // VALIDATE CART ITEM
    if (
        !is_array($item) ||
        !isset($item['product_id'], $item['quantity'])
    ) {

        $stockErrors[] = "Invalid cart information. Please review your cart.";

        $validCheckout = false;

        continue;
    }

    $product_id = filter_var(
        $item['product_id'],
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $item['quantity'],
        FILTER_VALIDATE_INT
    );

    if (
        !$product_id ||
        $product_id < 1 ||
        $quantity === false ||
        $quantity === null ||
        $quantity < 1 ||
        $quantity > 10
    ) {

        $stockErrors[] = "Invalid product quantity or information.";

        $validCheckout = false;

        continue;
    }

    // VALIDATE SIZE AND COLOR
    $allowedSizes = ['S', 'M', 'L', 'XL'];

    $allowedColors = ['Black', 'Beige', 'White'];

    $size = $item['size'] ?? '';

    $color = $item['color'] ?? '';

    if (
        !is_string($size) ||
        !in_array($size, $allowedSizes, true) ||
        !is_string($color) ||
        !in_array($color, $allowedColors, true)
    ) {

        $stockErrors[] = "Invalid size or color selection.";

        $validCheckout = false;

        continue;
    }

    // FETCH CURRENT PRODUCT INFORMATION
    $stmt = $conn->prepare("
        SELECT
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

    $product = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // CHECK PRODUCT EXISTS
    if (!$product) {

        $stockErrors[] = "A product in your cart is no longer available.";

        $validCheckout = false;

        continue;
    }

    // REFRESH PRODUCT INFORMATION
    $_SESSION['cart'][$key]['name'] = $product['product_name'];

    $_SESSION['cart'][$key]['price'] = (float)$product['price'];

    $_SESSION['cart'][$key]['image'] = $product['image'];

    // CHECK STOCK
    $availableStock = max(0, (int)$product['stock']);

    if ($availableStock <= 0) {

        $stockErrors[] = $product['product_name'] . " is out of stock.";

        $validCheckout = false;

        continue;
    }

    if ($quantity > $availableStock) {

        $stockErrors[] =
            "Only " . $availableStock .
            " units of " . $product['product_name'] .
            " are currently available.";

        $validCheckout = false;

        continue;
    }

    // CALCULATE SUBTOTAL
    $price = (float)$product['price'];

    $subtotal = $price * $quantity;

    $total += $subtotal;

    // ADD VERIFIED ITEM
    $checkoutItems[] = [

        'name' => $product['product_name'],

        'price' => $price,

        'quantity' => $quantity,

        'size' => $size,

        'color' => $color,

        'subtotal' => $subtotal

    ];

}

// CLOSE DATABASE CONNECTION
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout | FashionHub</title>

<link rel="stylesheet" href="style.css">

<link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap"
    rel="stylesheet"
>

<style>

.checkout-section {
    padding: 70px 8%;
    background: #faf8f5;
}

.checkout-heading {
    text-align: center;
    margin-bottom: 50px;
}

.checkout-heading p {
    letter-spacing: 4px;
    font-size: 12px;
}

.checkout-heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 45px;
}

.checkout-container {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 50px;
    max-width: 1200px;
    margin: auto;
}

.checkout-form,
.order-summary {
    background: white;
    padding: 35px;
}

.checkout-form h2,
.order-summary h2 {
    font-family: 'Playfair Display', serif;
    margin-bottom: 25px;
}

.checkout-form input,
.checkout-form textarea,
.checkout-form select {
    width: 100%;
    padding: 15px;
    margin-bottom: 18px;
    border: 1px solid #ddd;
    font-family: 'Poppins', sans-serif;
    box-sizing: border-box;
}

.checkout-form textarea {
    min-height: 100px;
    resize: vertical;
}

.checkout-form label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
}

.checkout-form button {
    width: 100%;
    padding: 17px;
    background: #171717;
    color: white;
    border: none;
    cursor: pointer;
    letter-spacing: 2px;
    transition: 0.3s;
}

.checkout-form button:hover {
    background: #a58b67;
}

.checkout-form button:disabled {
    background: #999;
    cursor: not-allowed;
}

.order-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.order-item p {
    font-size: 13px;
}

.order-total {
    display: flex;
    justify-content: space-between;
    margin-top: 25px;
    font-size: 20px;
    font-weight: bold;
}

.checkout-note {
    color: #777;
    font-size: 12px;
    margin-top: 20px;
    line-height: 1.7;
}

.stock-error {
    background: #ffe5e5;
    color: #c62828;
    padding: 15px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.8;
}

.cart-return {
    display: inline-block;
    margin-top: 15px;
    color: #171717;
    text-decoration: underline;
}

@media(max-width: 768px) {

    .checkout-container {
        grid-template-columns: 1fr;
    }

    .checkout-heading h1 {
        font-size: 32px;
    }

    .checkout-form,
    .order-summary {
        padding: 22px;
    }

}

</style>

</head>

<body>

<div class="announcement">
    FREE SHIPPING ON ORDERS ABOVE AED 100
</div>

<header>

<nav class="navbar">

    <div class="logo">
        FASHION<span>HUB.</span>
    </div>

    <ul class="nav-links">

        <li><a href="index.php">Home</a></li>

        <li><a href="shop.php">Shop</a></li>

        <li><a href="wishlist.php">Wishlist</a></li>

        <li><a href="cart.php">Cart</a></li>

        <li><a href="account.php">My Account</a></li>

    </ul>

</nav>

</header>

<section class="checkout-section">

    <div class="checkout-heading">

        <p>FASHIONHUB COLLECTION</p>

        <h1>Secure Checkout</h1>

        <p>Complete your details to place your order.</p>

    </div>

    <?php if (!$validCheckout): ?>

        <div class="stock-error">

            <strong>Stock Availability Problem</strong>

            <br>

            <?php foreach ($stockErrors as $error): ?>

                <?= e($error) ?>

                <br>

            <?php endforeach; ?>

            <a href="cart.php" class="cart-return">
                Return to Shopping Cart
            </a>

        </div>

    <?php endif; ?>

    <div class="checkout-container">

        <div class="checkout-form">

            <h2>Delivery Information</h2>

            <form action="place_order.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['checkout_token']) ?>"
                >

                <label>Full Name</label>

                <input
                    type="text"
                    name="customer_name"
                    value="<?= e($user['name']) ?>"
                    maxlength="150"
                    required
                >

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?= e($user['email']) ?>"
                    maxlength="150"
                    required
                >

                <label>Phone Number</label>

                <input
                    type="tel"
                    name="phone"
                    placeholder="Enter your phone number"
                    maxlength="30"
                    required
                >

                <label>Delivery Address</label>

                <textarea
                    name="address"
                    placeholder="House number, street name, building..."
                    maxlength="2000"
                    required
                ></textarea>

                <label>City</label>

                <input
                    type="text"
                    name="city"
                    placeholder="Enter your city"
                    maxlength="100"
                    required
                >

                <label>Postal Code</label>

                <input
                    type="text"
                    name="postal_code"
                    placeholder="Enter postal code"
                    maxlength="20"
                    required
                >

                <h2>Payment Method</h2>

                <select name="payment_method" required>

                    <option value="">Select Payment Method</option>

                    <option value="Cash on Delivery">
                        Cash on Delivery
                    </option>

                    <option value="Card (Demo)">
                        Card Payment (Demo)
                    </option>

                </select>

                <button
                    type="submit"
                    <?= !$validCheckout ? 'disabled' : '' ?>
                >
                    PLACE ORDER
                </button>

            </form>

            <p class="checkout-note">
                Your order details will be securely saved in FashionHub.
            </p>

        </div>

        <div class="order-summary">

            <h2>Your Order</h2>

            <?php foreach ($checkoutItems as $item): ?>

                <div class="order-item">

                    <div>

                        <strong>
                            <?= e($item['name']) ?>
                        </strong>

                        <p>
                            Size: <?= e($item['size']) ?>
                        </p>

                        <p>
                            Colour: <?= e($item['color']) ?>
                        </p>

                        <p>
                            Quantity: <?= (int)$item['quantity'] ?>
                        </p>

                    </div>

                    <strong>
                        AED <?= number_format($item['subtotal'], 2) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="order-total">

                <span>Total</span>

                <span>
                    AED <?= number_format($total, 2) ?>
                </span>

            </div>

            <p class="checkout-note">
                Shipping charges, if applicable, will be confirmed separately.
            </p>

            <p class="checkout-note">
                Card Payment (Demo) is not a real payment gateway.
            </p>

        </div>

    </div>

</section>

<footer>

    <h2>FASHIONHUB.</h2>

    <p>Luxury Fashion. Timeless Elegance.</p>

    <p>
        &copy; <?= date('Y') ?> FashionHub. All Rights Reserved.
    </p>

</footer>

</body>

</html>
```