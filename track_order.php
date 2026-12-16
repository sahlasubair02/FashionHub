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

// VALIDATE ORDER ID
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$order_id || $order_id < 1) {
    http_response_code(400);
    die("Invalid order ID.");
}

// FETCH CUSTOMER ORDER
$stmt = $conn->prepare("
    SELECT
        id,
        created_at,
        total_amount,
        payment_method,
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

// VERIFY ORDER OWNERSHIP
if (!$order) {
    http_response_code(404);
    die("Order not found.");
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

// ORDER STATUS
$status = trim((string)$order['order_status']);

// ALLOWED ORDER STATUSES
$status_order = [
    "Pending",
    "Processing",
    "Shipped",
    "Delivered"
];

// TIMELINE LABELS
$steps = [

    "Pending" => "Order Placed",

    "Processing" => "Processing",

    "Shipped" => "Shipped",

    "Delivered" => "Delivered"

];

// FIND CURRENT TIMELINE STEP
$current_step = array_search(
    $status,
    $status_order,
    true
);

// STATUS CSS CLASS
$allowed_statuses = [
    "Pending",
    "Processing",
    "Shipped",
    "Delivered",
    "Cancelled"
];

$statusClass = in_array(
    $status,
    $allowed_statuses,
    true
) ? strtolower($status) : "unknown";

// VALIDATE ORDER DATE
$orderDate = strtotime(
    (string)$order['created_at']
);

$formattedDate = $orderDate
    ? date('d M Y, h:i A', $orderDate)
    : 'Date unavailable';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Track Order | FashionHub</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f6f4f0;
    color: #222;
}

header {
    background: #171717;
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-family: 'Playfair Display', serif;
    color: white;
    font-size: 27px;
}

.logo span {
    color: #c5a46d;
}

header a {
    color: white;
    text-decoration: none;
    font-size: 13px;
}

header a:hover {
    color: #c5a46d;
}

.container {
    max-width: 850px;
    margin: 55px auto;
    padding: 0 20px;
}

.heading {
    text-align: center;
    margin-bottom: 35px;
}

.heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 38px;
    margin-bottom: 10px;
}

.heading p {
    color: #777;
    font-size: 14px;
    line-height: 1.7;
}

.card {
    background: white;
    padding: 35px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.order-info {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    border-bottom: 1px solid #eee;
    padding-bottom: 25px;
    margin-bottom: 30px;
}

.info-label {
    color: #888;
    font-size: 12px;
    margin-bottom: 6px;
}

.info-value {
    font-size: 15px;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.status-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 30px;
}

.status-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
}

.status-badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 12px;
}

.pending {
    background: #fff3d9;
    color: #98701e;
}

.processing {
    background: #e8f0ff;
    color: #3562a5;
}

.shipped {
    background: #eee8ff;
    color: #6946a5;
}

.delivered {
    background: #e4f5e8;
    color: #327344;
}

.cancelled {
    background: #ffe6e6;
    color: #b42318;
}

.unknown {
    background: #eee;
    color: #555;
}

.timeline {
    margin-top: 25px;
}

.timeline-step {
    display: flex;
    align-items: flex-start;
    gap: 18px;
    min-height: 95px;
    position: relative;
}

.circle {
    width: 36px;
    height: 36px;
    min-width: 36px;
    border-radius: 50%;
    background: #ddd;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    z-index: 1;
}

.timeline-step.completed .circle {
    background: #c5a46d;
}

.timeline-step:not(:last-child)::after {
    content: "";
    position: absolute;
    left: 17px;
    top: 36px;
    height: 59px;
    width: 2px;
    background: #ddd;
}

.timeline-step.completed:not(:last-child)::after {
    background: #c5a46d;
}

.step-text h3 {
    font-size: 15px;
    margin-bottom: 6px;
}

.step-text p {
    font-size: 12px;
    color: #888;
    line-height: 1.6;
}

.cancelled-box {
    text-align: center;
    padding: 30px 20px;
    background: #fff0f0;
    color: #b42318;
    border-radius: 8px;
}

.cancelled-box h2 {
    font-size: 22px;
    margin-bottom: 10px;
}

.cancelled-box p {
    line-height: 1.7;
}

.status-message {
    background: #f6f4f0;
    padding: 18px;
    border-radius: 6px;
    margin-top: 25px;
    font-size: 13px;
    line-height: 1.8;
    color: #666;
}

.back-link {
    display: inline-block;
    background: #171717;
    color: white;
    padding: 13px 25px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
    margin-top: 10px;
    transition: 0.3s;
}

.back-link:hover {
    background: #c5a46d;
    color: #171717;
}

@media (max-width: 600px) {

    .card {
        padding: 22px;
    }

    .heading h1 {
        font-size: 29px;
    }

    header {
        padding: 20px;
    }

    .logo {
        font-size: 23px;
    }

    .order-info {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .status-heading {
        align-items: flex-start;
        flex-direction: column;
    }

}

</style>

</head>

<body>

<header>

    <div class="logo">
        Fashion<span>Hub</span>
    </div>

    <a href="index.php">
        Back to Home
    </a>

</header>

<div class="container">

    <div class="heading">

        <h1>Track Your Order</h1>

        <p>
            Stay updated on the journey of your FashionHub order.
        </p>

    </div>

    <div class="card">

        <div class="order-info">

            <div>

                <p class="info-label">Order Number</p>

                <p class="info-value">
                    #<?php echo (int)$order['id']; ?>
                </p>

            </div>

            <div>

                <p class="info-label">Order Date</p>

                <p class="info-value">
                    <?php echo e($formattedDate); ?>
                </p>

            </div>

            <div>

                <p class="info-label">Order Total</p>

                <p class="info-value">
                    AED <?php

                    echo number_format(
                        (float)$order['total_amount'],
                        2
                    );

                    ?>
                </p>

            </div>

            <div>

                <p class="info-label">Payment Method</p>

                <p class="info-value">
                    <?php echo e($order['payment_method']); ?>
                </p>

            </div>

        </div>

        <div class="status-heading">

            <h2>Order Progress</h2>

            <span class="status-badge <?php echo e($statusClass); ?>">

                <?php echo e($status); ?>

            </span>

        </div>

        <?php if ($status === "Cancelled"): ?>

            <div class="cancelled-box">

                <h2>Order Cancelled</h2>

                <p>
                    This order has been cancelled by FashionHub.
                </p>

            </div>

        <?php elseif ($current_step !== false): ?>

            <div class="timeline">

                <?php foreach ($status_order as $index => $step): ?>

                    <div class="timeline-step <?php

                        echo ($index <= $current_step)
                            ? 'completed'
                            : '';

                    ?>">

                        <div class="circle">

                            <?php

                            echo ($index <= $current_step)
                                ? '✓'
                                : '';

                            ?>

                        </div>

                        <div class="step-text">

                            <h3>
                                <?php echo e($steps[$step]); ?>
                            </h3>

                            <p>

                                <?php

                                if ($index < $current_step) {

                                    echo "Completed";

                                } elseif ($index === $current_step) {

                                    echo "Your order is currently at this stage.";

                                } else {

                                    echo "Waiting for the previous stage.";

                                }

                                ?>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p>
                We could not recognize this order's current status.
                Please contact FashionHub support.
            </p>

        <?php endif; ?>

        <div class="status-message">

            Your order status is updated by the FashionHub administration team.

            Please check this page again for the latest order progress.

        </div>

    </div>

    <a href="my_orders.php" class="back-link">
        ← Back to My Orders
    </a>

</div>

</body>

</html>
```