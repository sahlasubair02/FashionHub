```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// INITIALIZE CART
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// GENERATE CSRF TOKEN
if (empty($_SESSION['cart_token'])) {
    $_SESSION['cart_token'] = bin2hex(random_bytes(32));
}

$message = "";

// HANDLE POST REQUESTS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VERIFY CSRF TOKEN
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['cart_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        die("Invalid request. Please refresh the page and try again.");
    }

    // REMOVE PRODUCT
    if (isset($_POST['remove'])) {

        $key = $_POST['remove'];

        if (
            is_string($key) &&
            isset($_SESSION['cart'][$key])
        ) {
            unset($_SESSION['cart'][$key]);
        }

        header("Location: cart.php");
        exit();
    }

    // UPDATE QUANTITY
    if (isset($_POST['update'])) {

        $key = $_POST['update'];

        $quantity = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !is_string($key) ||
            !isset($_SESSION['cart'][$key]) ||
            !is_array($_SESSION['cart'][$key])
        ) {

            $message = "Invalid cart item.";

        } elseif (
            $quantity === false ||
            $quantity === null ||
            $quantity < 1 ||
            $quantity > 10
        ) {

            $message = "Please enter a valid quantity between 1 and 10.";

        } else {

            $product_id = filter_var(
                $_SESSION['cart'][$key]['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$product_id || $product_id < 1) {

                unset($_SESSION['cart'][$key]);

                $message = "Invalid product removed from cart.";

            } else {

                $stmt = $conn->prepare("
                    SELECT stock
                    FROM products
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->bind_param("i", $product_id);
                $stmt->execute();

                $stockResult = $stmt->get_result();
                $stockData = $stockResult->fetch_assoc();

                $stmt->close();

                if (!$stockData) {

                    unset($_SESSION['cart'][$key]);

                    $message = "This product is no longer available.";

                } elseif ((int)$stockData['stock'] <= 0) {

                    $message = "This product is currently out of stock.";

                } elseif ($quantity > min(10, (int)$stockData['stock'])) {

                    $message = "Only " .
                        min(10, (int)$stockData['stock']) .
                        " items can be added.";

                } else {

                    $_SESSION['cart'][$key]['quantity'] = $quantity;

                }

            }

        }

        if ($message === "") {
            header("Location: cart.php");
            exit();
        }

    }

}

// VERIFY CART PRODUCTS AGAINST DATABASE
$cartWarnings = [];

$validCheckout = !empty($_SESSION['cart']);

$total = 0;

$verifiedCart = [];

foreach ($_SESSION['cart'] as $key => $item) {

    // VALIDATE CART ITEM
    if (
        !is_array($item) ||
        !isset($item['product_id']) ||
        !isset($item['quantity'])
    ) {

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

    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    $stmt->close();

    // PRODUCT DELETED
    if (!$product) {

        $item['unavailable'] = true;
        $item['available_stock'] = 0;

        $verifiedCart[$key] = $item;

        $cartWarnings[$key] = "This product is no longer available. Please remove it.";

        $validCheckout = false;
        continue;

    }

    // REFRESH PRODUCT INFORMATION
    $item['product_id'] = (int)$product_id;
    $item['name'] = $product['product_name'];
    $item['price'] = (float)$product['price'];
    $item['image'] = $product['image'];

    $stock = max(0, (int)$product['stock']);

    $item['available_stock'] = $stock;
    $item['unavailable'] = false;

    // CHECK STOCK
    if ($stock <= 0) {

        $cartWarnings[$key] = "This product is out of stock. Please remove it.";

        $validCheckout = false;

    } elseif ($quantity > $stock) {

        $item['quantity'] = $stock;

        $cartWarnings[$key] = "Quantity adjusted to available stock (" . $stock . ").";

    }

    // CALCULATE TOTAL
    if ($stock > 0) {
        $total += $item['price'] * $item['quantity'];
    }

    $verifiedCart[$key] = $item;

}

// SAVE VERIFIED CART
$_SESSION['cart'] = $verifiedCart;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Shopping Cart | FashionHub</title>

<link rel="stylesheet" href="style.css">

<link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap"
    rel="stylesheet"
>

<style>

.cart-stock-warning {
    background: #fff3cd;
    color: #856404;
    padding: 12px;
    margin: 12px 0;
    font-size: 12px;
    border-radius: 4px;
}

.cart-stock-error {
    background: #ffe5e5;
    color: #c62828;
    padding: 12px;
    margin: 12px 0;
    font-size: 12px;
    border-radius: 4px;
}

.stock-available {
    color: #218838;
    font-size: 12px;
    margin-top: 8px;
}

.stock-low {
    color: #856404;
    font-size: 12px;
    margin-top: 8px;
}

.cart-message {
    padding: 14px;
    margin-bottom: 20px;
    background: #ffe5e5;
    color: #c62828;
}

.checkout-disabled {
    display: block;
    padding: 15px;
    background: #999;
    color: white;
    text-align: center;
    margin-top: 15px;
    cursor: not-allowed;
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

<section class="cart-section">

    <div class="cart-heading">

        <p>YOUR SELECTION</p>

        <h1>Shopping Cart</h1>

    </div>

    <?php if ($message !== ""): ?>

        <div class="cart-message">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <?php if (empty($_SESSION['cart'])): ?>

        <div class="empty-cart">

            <h2>Your Cart Is Empty</h2>

            <p>Discover something beautiful from our collection.</p>

            <a href="shop.php">CONTINUE SHOPPING</a>

        </div>

    <?php else: ?>

        <div class="cart-container">

            <div class="cart-items">

                <?php foreach ($_SESSION['cart'] as $key => $item): ?>

                    <div class="cart-item">

                        <div class="cart-item-image">

                            <img
                                src="<?= e($item['image'] ?? '') ?>"
                                alt="<?= e($item['name'] ?? 'Product') ?>"
                            >

                        </div>

                        <div class="cart-item-details">

                            <h3>
                                <?= e($item['name'] ?? 'Unavailable Product') ?>
                            </h3>

                            <p>
                                Size:
                                <?= e($item['size'] ?? 'N/A') ?>
                            </p>

                            <p>
                                Colour:
                                <?= e($item['color'] ?? 'N/A') ?>
                            </p>

                            <p>
                                Price:
                                AED <?= number_format((float)($item['price'] ?? 0), 2) ?>
                            </p>

                            <?php if (!empty($item['unavailable'])): ?>

                                <div class="cart-stock-error">
                                    This product is no longer available.
                                </div>

                            <?php elseif (($item['available_stock'] ?? 0) <= 0): ?>

                                <div class="cart-stock-error">
                                    Out of stock. Please remove this product.
                                </div>

                            <?php elseif ($item['available_stock'] <= 5): ?>

                                <p class="stock-low">
                                    Only <?= (int)$item['available_stock'] ?> left in stock!
                                </p>

                            <?php else: ?>

                                <p class="stock-available">
                                    In Stock
                                </p>

                            <?php endif; ?>

                            <?php if (
                                empty($item['unavailable']) &&
                                ($item['available_stock'] ?? 0) > 0
                            ): ?>

                                <form method="POST" class="cart-quantity-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION['cart_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="update"
                                        value="<?= e((string)$key) ?>"
                                    >

                                    <input
                                        type="number"
                                        name="quantity"
                                        value="<?= (int)$item['quantity'] ?>"
                                        min="1"
                                        max="<?= min(10, (int)$item['available_stock']) ?>"
                                        required
                                    >

                                    <button type="submit">
                                        UPDATE
                                    </button>

                                </form>

                            <?php endif; ?>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION['cart_token']) ?>"
                                >

                                <button
                                    type="submit"
                                    name="remove"
                                    value="<?= e((string)$key) ?>"
                                    class="remove-btn"
                                >
                                    REMOVE
                                </button>

                            </form>

                            <h4>
                                Subtotal:

                                AED <?= number_format(
                                    (float)($item['price'] ?? 0) *
                                    (int)($item['quantity'] ?? 0),
                                    2
                                ) ?>
                            </h4>

                            <?php if (isset($cartWarnings[$key])): ?>

                                <div class="cart-stock-warning">
                                    <?= e($cartWarnings[$key]) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <div class="cart-summary">

                <h2>Order Summary</h2>

                <div class="summary-row">

                    <span>Subtotal</span>

                    <span>
                        AED <?= number_format($total, 2) ?>
                    </span>

                </div>

                <div class="summary-row">

                    <span>Shipping</span>

                    <span>Calculated at checkout</span>

                </div>

                <hr>

                <div class="summary-total">

                    <h3>Total</h3>

                    <h3>
                        AED <?= number_format($total, 2) ?>
                    </h3>

                </div>

                <?php if ($validCheckout && !empty($_SESSION['cart'])): ?>

                    <a href="checkout.php" class="checkout-btn">
                        PROCEED TO CHECKOUT
                    </a>

                <?php else: ?>

                    <div class="checkout-disabled">
                        FIX CART ISSUES TO CHECKOUT
                    </div>

                <?php endif; ?>

                <a href="shop.php" class="continue-shopping">
                    CONTINUE SHOPPING
                </a>

            </div>

        </div>

    <?php endif; ?>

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

<?php

$conn->close();

?>
```