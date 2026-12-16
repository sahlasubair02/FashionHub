```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// CUSTOMER LOGIN CHECK
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// FETCH CUSTOMER ORDERS
$stmt = $conn->prepare("
    SELECT
        id,
        customer_name,
        address,
        city,
        postal_code,
        payment_method,
        total_amount,
        order_status,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$ordersResult = $stmt->get_result();

$orders = [];
$orderIds = [];

while ($order = $ordersResult->fetch_assoc()) {

    $orders[] = $order;

    $orderIds[] = (int)$order['id'];

}

$stmt->close();

// FETCH ALL ORDER ITEMS
$orderItems = [];

if (!empty($orderIds)) {

    $placeholders = implode(
        ',',
        array_fill(0, count($orderIds), '?')
    );

    $types = str_repeat('i', count($orderIds));

    $itemStmt = $conn->prepare("
        SELECT
            order_id,
            product_name,
            price,
            quantity,
            size,
            color
        FROM order_items
        WHERE order_id IN ($placeholders)
        ORDER BY id ASC
    ");

    $itemStmt->bind_param($types, ...$orderIds);
    $itemStmt->execute();

    $itemsResult = $itemStmt->get_result();

    while ($item = $itemsResult->fetch_assoc()) {

        $currentOrderId = (int)$item['order_id'];

        $orderItems[$currentOrderId][] = $item;

    }

    $itemStmt->close();

}

// CLOSE DATABASE CONNECTION
$conn->close();

// HTML ESCAPING
function e($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}

// STATUS BADGE CLASS
function getStatusClass($status) {

    switch (strtolower(trim((string)$status))) {

        case 'pending':
            return 'status-pending';

        case 'processing':
            return 'status-processing';

        case 'shipped':
            return 'status-shipped';

        case 'delivered':
            return 'status-delivered';

        case 'cancelled':
            return 'status-cancelled';

        default:
            return 'status-default';

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Orders | FashionHub</title>

<link rel="stylesheet" href="style.css">

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

.orders-section {
    padding: 70px 8%;
    background: #faf8f5;
    min-height: 70vh;
}

.orders-heading {
    text-align: center;
    margin-bottom: 45px;
}

.orders-heading p {
    letter-spacing: 2px;
    font-size: 12px;
    color: #888;
}

.orders-heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 42px;
    margin: 15px 0;
}

.order-count {
    display: inline-block;
    background: #f0e9df;
    padding: 8px 18px;
    margin-top: 10px;
    font-size: 13px;
}

.order-card {
    background: white;
    padding: 30px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid #eee;
    padding-bottom: 20px;
}

.order-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    margin: 0 0 8px;
}

.order-date {
    color: #888;
    font-size: 12px;
}

.order-status {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.status-pending {
    background: #fff3d9;
    color: #98701e;
}

.status-processing {
    background: #e8f0ff;
    color: #3562a5;
}

.status-shipped {
    background: #eee8ff;
    color: #6946a5;
}

.status-delivered {
    background: #e4f5e8;
    color: #327344;
}

.status-cancelled {
    background: #ffe6e6;
    color: #b52d2d;
}

.status-default {
    background: #f0f0f0;
    color: #555;
}

.order-details {
    padding: 22px 0;
    line-height: 1.8;
}

.order-details p {
    margin: 8px 0;
    color: #555;
    overflow-wrap: anywhere;
}

.order-details strong {
    color: #222;
}

.products-heading {
    margin-top: 20px;
    font-weight: 600;
}

.product-order-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 13px 15px;
    margin: 10px 0;
    background: #faf8f5;
    font-size: 13px;
}

.product-info {
    line-height: 1.8;
}

.product-subtotal {
    font-weight: 600;
    white-space: nowrap;
}

.order-total {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    font-size: 20px;
    font-weight: bold;
    border-top: 1px solid #eee;
    padding-top: 22px;
}

.order-actions {
    margin-top: 22px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.track-btn {
    display: inline-block;
    background: #171717;
    color: white;
    padding: 13px 25px;
    text-decoration: none;
    font-size: 12px;
    letter-spacing: 1px;
    transition: 0.3s;
}

.track-btn:hover {
    background: #c5a46d;
    color: #171717;
}

.empty-orders {
    text-align: center;
    padding: 70px 20px;
    background: white;
}

.empty-orders h2 {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
}

.empty-orders p {
    color: #777;
}

.shop-btn {
    display: inline-block;
    background: #171717;
    color: white;
    padding: 15px 30px;
    text-decoration: none;
    margin-top: 20px;
    transition: 0.3s;
}

.shop-btn:hover {
    background: #a58b67;
}

@media (max-width: 600px) {

    .orders-section {
        padding: 40px 5%;
    }

    .orders-heading h1 {
        font-size: 32px;
    }

    .order-card {
        padding: 20px;
    }

    .product-order-item {
        flex-direction: column;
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

<section class="orders-section">

    <div class="orders-heading">

        <p>YOUR FASHIONHUB ACCOUNT</p>

        <h1>My Orders</h1>

        <p>Track and manage your purchases.</p>

        <div class="order-count">

            TOTAL ORDERS:
            <?php echo count($orders); ?>

        </div>

    </div>

    <?php if (!empty($orders)): ?>

        <?php foreach ($orders as $order): ?>

            <?php

            $order_id = (int)$order['id'];

            $items = $orderItems[$order_id] ?? [];

            ?>

            <div class="order-card">

                <div class="order-header">

                    <div>

                        <h3>
                            Order #<?php echo $order_id; ?>
                        </h3>

                        <span class="order-date">

                            Placed on:

                            <?php

                            $timestamp = strtotime(
                                $order['created_at']
                            );

                            echo $timestamp
                                ? date('d M Y, h:i A', $timestamp)
                                : 'Date unavailable';

                            ?>

                        </span>

                    </div>

                    <div>

                        <span class="order-status <?php
                            echo e(
                                getStatusClass(
                                    $order['order_status']
                                )
                            );
                        ?>">

                            <?php
                            echo e($order['order_status']);
                            ?>

                        </span>

                    </div>

                </div>

                <div class="order-details">

                    <p>
                        <strong>Customer:</strong>
                        <?php echo e($order['customer_name']); ?>
                    </p>

                    <p>
                        <strong>Payment Method:</strong>
                        <?php echo e($order['payment_method']); ?>
                    </p>

                    <p>
                        <strong>Delivery Address:</strong>

                        <?php

                        echo e(
                            $order['address'] . ', ' .
                            $order['city'] . ' - ' .
                            $order['postal_code']
                        );

                        ?>

                    </p>

                    <p class="products-heading">
                        ORDERED PRODUCTS
                    </p>

                    <?php if (!empty($items)): ?>

                        <?php foreach ($items as $item): ?>

                            <div class="product-order-item">

                                <div class="product-info">

                                    <strong>
                                        <?php
                                        echo e($item['product_name']);
                                        ?>
                                    </strong>

                                    <br>

                                    Quantity:
                                    <?php
                                    echo (int)$item['quantity'];
                                    ?>

                                    |

                                    Size:
                                    <?php
                                    echo e($item['size']);
                                    ?>

                                    |

                                    Colour:
                                    <?php
                                    echo e($item['color']);
                                    ?>

                                    <br>

                                    Unit Price:

                                    AED <?php

                                    echo number_format(
                                        (float)$item['price'],
                                        2
                                    );

                                    ?>

                                </div>

                                <div class="product-subtotal">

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

                    <?php else: ?>

                        <p>No product details found for this order.</p>

                    <?php endif; ?>

                </div>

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

                <div class="order-actions">

                    <a
                        href="track_order.php?id=<?php echo $order_id; ?>"
                        class="track-btn"
                    >
                        TRACK ORDER →
                    </a>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-orders">

            <h2>No Orders Yet</h2>

            <p>
                You haven't placed any orders with FashionHub.
            </p>

            <a href="shop.php" class="shop-btn">
                START SHOPPING
            </a>

        </div>

    <?php endif; ?>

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