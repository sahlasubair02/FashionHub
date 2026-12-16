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

// VALIDATE ORDER ID
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (
    !$order_id ||
    $order_id < 1 ||
    !isset($_SESSION['last_order_id']) ||
    (int)$_SESSION['last_order_id'] !== $order_id
) {
    http_response_code(403);
    die("Invalid order confirmation.");
}

// CUSTOMER ID
$user_id = (int)$_SESSION['user_id'];

// FETCH ORDER
$stmt = $conn->prepare("
    SELECT
        id,
        customer_name,
        email,
        phone,
        address,
        city,
        postal_code,
        payment_method,
        total_amount,
        order_status
    FROM orders
    WHERE id = ?
    AND user_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();

$stmt->close();

// CHECK ORDER EXISTS
if (!$order) {
    http_response_code(404);
    die("Order not found.");
}

// FETCH ORDER ITEMS
$itemStmt = $conn->prepare("
    SELECT
        product_name,
        price,
        quantity,
        size,
        color
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
");

$itemStmt->bind_param("i", $order_id);
$itemStmt->execute();

$itemsResult = $itemStmt->get_result();

$orderItems = [];

while ($item = $itemsResult->fetch_assoc()) {
    $orderItems[] = $item;
}

$itemStmt->close();

// CHECK ORDER ITEMS
if (empty($orderItems)) {

    http_response_code(500);

    die("Order details could not be found.");
}

// CLOSE DATABASE CONNECTION
$conn->close();

// ESCAPE OUTPUT
function e($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Confirmed | FashionHub</title>

<link rel="stylesheet" href="style.css">

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

.confirmation-section {
    min-height: 70vh;
    padding: 60px 20px;
    background: #faf8f5;
}

.confirmation-container {
    max-width: 850px;
    margin: auto;
}

.confirmation-card {
    background: white;
    padding: 45px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.06);
}

.success-header {
    text-align: center;
    padding-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.success-icon {
    font-size: 55px;
    color: #6d8b62;
    margin-bottom: 15px;
}

.success-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: 40px;
    margin: 10px 0;
}

.success-header p {
    color: #777;
    line-height: 1.8;
}

.order-number {
    background: #f5f1eb;
    padding: 20px;
    margin-top: 25px;
}

.order-number p {
    font-size: 12px;
    letter-spacing: 2px;
    margin-bottom: 8px;
}

.order-number strong {
    font-size: 25px;
}

.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    margin: 35px 0 20px;
}

.order-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.detail-box {
    background: #faf8f5;
    padding: 18px;
    overflow-wrap: anywhere;
}

.detail-box small {
    display: block;
    color: #888;
    margin-bottom: 7px;
}

.detail-box strong {
    color: #222;
}

.order-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 20px 0;
    border-bottom: 1px solid #eee;
}

.item-info h3 {
    font-size: 16px;
    margin: 0 0 8px;
}

.item-info p {
    font-size: 13px;
    color: #777;
    margin: 5px 0;
}

.item-price {
    font-weight: 600;
    white-space: nowrap;
}

.order-total {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 25px 0;
    font-size: 20px;
    font-weight: 600;
    border-bottom: 1px solid #eee;
}

.status-badge {
    display: inline-block;
    padding: 7px 15px;
    background: #fff3d9;
    color: #9b701f;
    border-radius: 20px;
    font-size: 13px;
}

.continue-btn {
    display: inline-block;
    padding: 15px 35px;
    background: #171717;
    color: white;
    text-decoration: none;
    letter-spacing: 2px;
    margin-top: 25px;
}

.continue-btn:hover {
    background: #a58b67;
}

.action-links {
    text-align: center;
    margin-top: 25px;
}

.action-links a {
    color: #333;
    margin: 0 10px;
    text-decoration: underline;
}

@media (max-width: 600px) {

    .confirmation-section {
        padding: 30px 12px;
    }

    .confirmation-card {
        padding: 25px 18px;
    }

    .success-header h1 {
        font-size: 32px;
    }

    .order-details {
        grid-template-columns: 1fr;
    }

    .order-item {
        align-items: flex-start;
        gap: 10px;
    }

    .order-total {
        font-size: 17px;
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

<section class="confirmation-section">

<div class="confirmation-container">

<div class="confirmation-card">

    <div class="success-header">

        <div class="success-icon">✓</div>

        <h1>Thank You!</h1>

        <p>Your order has been placed successfully.</p>

        <div class="order-number">

            <p>YOUR ORDER NUMBER</p>

            <strong>
                #<?php echo (int)$order['id']; ?>
            </strong>

        </div>

    </div>

    <h2 class="section-title">Order Information</h2>

    <div class="order-details">

        <div class="detail-box">

            <small>Customer Name</small>

            <strong>
                <?php echo e($order['customer_name']); ?>
            </strong>

        </div>

        <div class="detail-box">

            <small>Email Address</small>

            <strong>
                <?php echo e($order['email']); ?>
            </strong>

        </div>

        <div class="detail-box">

            <small>Phone Number</small>

            <strong>
                <?php echo e($order['phone']); ?>
            </strong>

        </div>

        <div class="detail-box">

            <small>Payment Method</small>

            <strong>
                <?php echo e($order['payment_method']); ?>
            </strong>

        </div>

        <div class="detail-box">

            <small>Delivery Address</small>

            <strong>
                <?php
                echo nl2br(
                    e(
                        $order['address'] . ', ' .
                        $order['city'] . ' - ' .
                        $order['postal_code']
                    )
                );
                ?>
            </strong>

        </div>

        <div class="detail-box">

            <small>Order Status</small>

            <span class="status-badge">
                <?php echo e($order['order_status']); ?>
            </span>

        </div>

    </div>

    <h2 class="section-title">Your Ordered Products</h2>

    <?php foreach ($orderItems as $item): ?>

        <div class="order-item">

            <div class="item-info">

                <h3>
                    <?php echo e($item['product_name']); ?>
                </h3>

                <p>
                    Size: <?php echo e($item['size']); ?>
                </p>

                <p>
                    Colour: <?php echo e($item['color']); ?>
                </p>

                <p>
                    Quantity: <?php echo (int)$item['quantity']; ?>
                </p>

                <p>
                    Unit Price:
                    AED <?php
                    echo number_format(
                        (float)$item['price'],
                        2
                    );
                    ?>
                </p>

            </div>

            <div class="item-price">

                AED <?php

                echo number_format(
                    (float)$item['price'] *
                    (int)$item['quantity'],
                    2
                );

                ?>

            </div>

        </div>

    <?php endforeach; ?>

    <div class="order-total">

        <span>Order Total</span>

        <span>
            AED <?php
            echo number_format(
                (float)$order['total_amount'],
                2
            );
            ?>
        </span>

    </div>

    <div class="success-header" style="border:none; padding-top:30px;">

        <p>
            We appreciate your shopping with FashionHub.
            Thank you for choosing us!
        </p>

        <a href="shop.php" class="continue-btn">
            CONTINUE SHOPPING
        </a>

        <div class="action-links">

            <a href="my_orders.php">
                VIEW MY ORDERS
            </a>

        </div>

    </div>

</div>

</div>

</section>

<footer>

    <h2>FASHIONHUB.</h2>

    <p>Luxury Fashion. Timeless Elegance.</p>

    <p>
        © <?php echo date('Y'); ?>
        FashionHub. All Rights Reserved.
    </p>

</footer>

</body>
</html>
```