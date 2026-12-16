
<?php

// LOAD SECURE SESSION AND DATABASE CONFIGURATION
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/config/database.php";

// ADMIN LOGIN CHECK
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// HTML ESCAPING FUNCTION
function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// VALIDATE ORDER ID
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$order_id || $order_id < 1) {
    http_response_code(400);
    exit("Invalid order ID.");
}

// INITIALIZE VARIABLES
$product_rows = [];
$product_count = 0;
$total_quantity = 0;
$calculated_total = 0;

try {

    // FETCH ORDER DETAILS
    $stmt = $conn->prepare("
        SELECT *
        FROM orders
        WHERE id = ?
    ");

    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    $stmt->close();

    if (!$order) {
        http_response_code(404);
        exit("Order not found.");
    }

    // FETCH ORDERED PRODUCTS
    $stmt = $conn->prepare("
        SELECT *
        FROM order_items
        WHERE order_id = ?
    ");

    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $items = $stmt->get_result();

    // COLLECT PRODUCT INFORMATION
    while ($item = $items->fetch_assoc()) {

        $quantity = (int)$item['quantity'];
        $price = (float)$item['price'];

        $subtotal = $price * $quantity;

        $total_quantity += $quantity;
        $calculated_total += $subtotal;

        $item['subtotal'] = $subtotal;

        $product_rows[] = $item;
    }

    $product_count = count($product_rows);

    $stmt->close();
    $conn->close();

} catch (Throwable $error) {

    error_log(
        "Admin order details error: " . $error->getMessage()
    );

    http_response_code(500);

    exit("Unable to load order details. Please try again later.");

}

// STATUS BADGE
function getStatusClass($status)
{
    switch ($status) {

        case 'Pending':
            return 'status-pending';

        case 'Processing':
            return 'status-processing';

        case 'Shipped':
            return 'status-shipped';

        case 'Delivered':
            return 'status-delivered';

        case 'Cancelled':
            return 'status-cancelled';

        default:
            return 'status-pending';
    }
}

$order_status = $order['order_status'] ?? 'Pending';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Invoice | FashionHub</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f7f5f1;
    color: #222;
}

.sidebar {
    width: 250px;
    min-height: 100vh;
    background: #171717;
    position: fixed;
    padding: 30px 20px;
}

.logo {
    font-family: 'Playfair Display', serif;
    color: white;
    font-size: 25px;
    margin-bottom: 40px;
}

.logo span {
    color: #c5a77d;
}

.sidebar h3 {
    color: #a58b67;
    font-size: 12px;
    margin-bottom: 20px;
    letter-spacing: 2px;
}

.sidebar a {
    display: block;
    color: #ddd;
    text-decoration: none;
    padding: 13px;
    margin-bottom: 8px;
    font-size: 14px;
}

.sidebar a:hover {
    background: #a58b67;
    color: white;
}

.main-content {
    margin-left: 250px;
    padding: 40px;
}

h1 {
    font-family: 'Playfair Display', serif;
    margin-bottom: 25px;
    font-size: 35px;
}

.card {
    background: white;
    padding: 30px;
    margin-bottom: 25px;
    border-radius: 5px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.card h2 {
    font-family: 'Playfair Display', serif;
    margin-bottom: 20px;
    font-size: 23px;
}

.details p {
    margin-bottom: 12px;
    color: #555;
    line-height: 1.7;
}

.details strong {
    color: #222;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

th {
    background: #f5f1eb;
}

.status {
    display: inline-block;
    padding: 7px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-pending {
    background: #fff0c2;
    color: #8a6200;
}

.status-processing {
    background: #dbeafe;
    color: #1d4ed8;
}

.status-shipped {
    background: #e9d5ff;
    color: #7e22ce;
}

.status-delivered {
    background: #d1fae5;
    color: #047857;
}

.status-cancelled {
    background: #fee2e2;
    color: #b91c1c;
}

.back-btn,
.print-btn {
    display: inline-block;
    padding: 13px 25px;
    margin-bottom: 25px;
    border: none;
    text-decoration: none;
    cursor: pointer;
    font-size: 13px;
    letter-spacing: 1px;
}

.back-btn {
    background: #171717;
    color: white;
    margin-right: 10px;
}

.print-btn {
    background: #a58b67;
    color: white;
}

.back-btn:hover {
    background: #444;
}

.print-btn:hover {
    background: #806746;
}

.invoice-header {
    text-align: center;
    padding-bottom: 25px;
    border-bottom: 1px solid #eee;
    margin-bottom: 25px;
}

.invoice-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
}

.invoice-header p {
    color: #888;
    letter-spacing: 2px;
    font-size: 12px;
}

.summary-box {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
}

.summary-item {
    background: white;
    padding: 20px;
    flex: 1;
    border-radius: 5px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.summary-item p {
    color: #888;
    font-size: 12px;
    margin-bottom: 8px;
}

.summary-item h3 {
    font-size: 23px;
}

.total {
    text-align: right;
    font-size: 22px;
    font-weight: 600;
    margin-top: 25px;
}

.footer-note {
    text-align: center;
    padding: 25px;
    color: #888;
    letter-spacing: 2px;
    font-size: 12px;
}

@media (max-width: 800px) {

    .sidebar {
        width: 100%;
        min-height: auto;
        position: relative;
    }

    .main-content {
        margin-left: 0;
        padding: 20px;
        overflow-x: auto;
    }

    .summary-box {
        flex-direction: column;
    }

}

@media print {

    body {
        background: white;
    }

    .sidebar,
    .back-btn,
    .print-btn {
        display: none !important;
    }

    .main-content {
        margin: 0;
        padding: 0;
    }

    .card,
    .summary-item {
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
    }

    .invoice-header {
        margin-top: 20px;
    }

    table {
        min-width: 100%;
    }

}

</style>

</head>

<body>

<div class="sidebar">

    <div class="logo">
        FASHION<span>HUB.</span>
    </div>

    <h3>ADMIN MENU</h3>

    <a href="admin_dashboard.php">Dashboard</a>
    <a href="admin_products.php">Manage Products</a>
    <a href="admin_orders.php">Manage Orders</a>
    <a href="admin_categories.php">Manage Categories</a>
    <a href="admin_customers.php">View Customers</a>
    <a href="admin_logout.php">Logout</a>

</div>

<div class="main-content">

    <a href="admin_orders.php" class="back-btn">
        ← BACK TO ORDERS
    </a>

    <button onclick="window.print()" class="print-btn">
        PRINT INVOICE
    </button>

    <div class="invoice-header">

        <h2>FASHIONHUB.</h2>

        <p>LUXURY FASHION. TIMELESS ELEGANCE.</p>

        <h1>ORDER INVOICE</h1>

    </div>

    <div class="summary-box">

        <div class="summary-item">

            <p>ORDER NUMBER</p>

            <h3>#<?php echo (int)$order['id']; ?></h3>

        </div>

        <div class="summary-item">

            <p>TOTAL PRODUCTS</p>

            <h3><?php echo $product_count; ?></h3>

        </div>

        <div class="summary-item">

            <p>TOTAL QUANTITY</p>

            <h3><?php echo $total_quantity; ?></h3>

        </div>

    </div>

    <div class="card">

        <h2>Order Information</h2>

        <div class="details">

            <p>
                <strong>Order ID:</strong>
                #<?php echo (int)$order['id']; ?>
            </p>

            <p>
                <strong>Order Date:</strong>
                <?php echo htmlspecialchars($order['created_at'] ?? ''); ?>
            </p>

            <p>
                <strong>Payment Method:</strong>
                <?php echo htmlspecialchars($order['payment_method'] ?? ''); ?>
            </p>

            <p>
                <strong>Order Status:</strong>

                <span class="status <?php echo getStatusClass($order_status); ?>">
                    <?php echo htmlspecialchars($order_status); ?>
                </span>

            </p>

        </div>

    </div>

    <div class="card">

        <h2>Customer Information</h2>

        <div class="details">

            <p>
                <strong>Name:</strong>
                <?php echo htmlspecialchars($order['customer_name'] ?? ''); ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?php echo htmlspecialchars($order['email'] ?? ''); ?>
            </p>

            <p>
                <strong>Phone:</strong>
                <?php echo htmlspecialchars($order['phone'] ?? ''); ?>
            </p>

            <p>
                <strong>Address:</strong>
                <?php echo htmlspecialchars($order['address'] ?? ''); ?>
            </p>

            <p>
                <strong>City:</strong>
                <?php echo htmlspecialchars($order['city'] ?? ''); ?>
            </p>

            <p>
                <strong>Postal Code:</strong>
                <?php echo htmlspecialchars($order['postal_code'] ?? ''); ?>
            </p>

        </div>

    </div>

    <div class="card">

        <h2>Purchased Products</h2>

        <div style="overflow-x:auto;">

            <table>

                <thead>

                    <tr>
                        <th>Product</th>
                        <th>Size</th>
                        <th>Colour</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($product_rows)): ?>

                        <?php foreach ($product_rows as $item): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($item['product_name'] ?? ''); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item['size'] ?? ''); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item['color'] ?? ''); ?>
                                </td>

                                <td>
                                    AED <?php echo number_format((float)$item['price'], 2); ?>
                                </td>

                                <td>
                                    <?php echo (int)$item['quantity']; ?>
                                </td>

                                <td>
                                    AED <?php echo number_format($item['subtotal'], 2); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">
                                No products found for this order.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="total">

            Order Total:

            AED <?php echo number_format((float)$order['total_amount'], 2); ?>

        </div>

    </div>

    <div class="footer-note">

        THANK YOU FOR SHOPPING WITH FASHIONHUB.

    </div>

</div>

</body>

</html>