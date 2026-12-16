```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

// LOAD DATABASE CONNECTION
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

// CREATE CSRF TOKEN
if (
    empty($_SESSION['order_token']) ||
    !is_string($_SESSION['order_token'])
) {
    $_SESSION['order_token'] = bin2hex(random_bytes(32));
}

// INITIALIZE MESSAGES
$message = "";
$message_type = "";

// ALLOWED ORDER STATUSES
$allowedStatuses = [
    'Pending',
    'Processing',
    'Shipped',
    'Delivered',
    'Cancelled'
];

// UPDATE ORDER STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFY CSRF TOKEN
    $token = $_POST['order_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['order_token'], $token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    // VALIDATE ORDER ID
    $order_id = filter_input(
        INPUT_POST,
        'order_id',
        FILTER_VALIDATE_INT
    );

    // VALIDATE ORDER STATUS
    $order_status = $_POST['order_status'] ?? '';

    if (is_string($order_status)) {
        $order_status = trim($order_status);
    }

    if (!$order_id || $order_id < 1) {

        $message = "Invalid order ID.";
        $message_type = "error";

    } elseif (
        !is_string($order_status) ||
        !in_array($order_status, $allowedStatuses, true)
    ) {

        $message = "Invalid order status.";
        $message_type = "error";

    } else {

        try {

            // START TRANSACTION
            $conn->begin_transaction();

            // CHECK AND LOCK ORDER
            $stmt = $conn->prepare("
                SELECT id
                FROM orders
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $order_id);
            $stmt->execute();

            $existingOrder = $stmt
                ->get_result()
                ->fetch_assoc();

            $stmt->close();

            if (!$existingOrder) {

                $conn->rollback();

                $message = "Order not found.";
                $message_type = "error";

            } else {

                // UPDATE ORDER STATUS
                $stmt = $conn->prepare("
                    UPDATE orders
                    SET order_status = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "si",
                    $order_status,
                    $order_id
                );

                $stmt->execute();
                $stmt->close();

                // COMMIT TRANSACTION
                $conn->commit();

                // SUCCESS MESSAGE
                $_SESSION['order_message'] =
                    "Order status updated successfully!";

                $_SESSION['order_message_type'] = "success";

                // REGENERATE CSRF TOKEN
                $_SESSION['order_token'] = bin2hex(random_bytes(32));

                // REDIRECT
                header("Location: admin_orders.php");
                exit();
            }

        } catch (Throwable $e) {

            // ROLLBACK IF TRANSACTION IS ACTIVE
            try {
                $conn->rollback();
            } catch (Throwable $rollbackError) {
                error_log(
                    "Order rollback error: " .
                    $rollbackError->getMessage()
                );
            }

            error_log(
                "Order status update error: " .
                $e->getMessage()
            );

            $message = "Unable to update order status. Please try again.";
            $message_type = "error";
        }
    }
}

// DISPLAY SUCCESS MESSAGE
if (isset($_SESSION['order_message'])) {

    $message = $_SESSION['order_message'];

    $message_type = $_SESSION['order_message_type'] ?? 'success';

    unset($_SESSION['order_message']);
    unset($_SESSION['order_message_type']);
}

// FETCH ORDERS
try {

    $orders = $conn->query("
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
            order_status,
            created_at
        FROM orders
        ORDER BY id DESC
    ");

} catch (Throwable $e) {

    error_log(
        "Admin orders fetch error: " .
        $e->getMessage()
    );

    http_response_code(500);

    exit("Unable to load orders. Please try again.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Orders | FashionHub Admin</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #faf8f5;
    color: #222;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #171717;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 35px 25px;
    overflow-y: auto;
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    margin-bottom: 50px;
}

.logo span {
    color: #c4a77d;
}

.sidebar p {
    color: #aaa;
    font-size: 11px;
    letter-spacing: 2px;
    margin-bottom: 20px;
}

.sidebar a {
    display: block;
    color: #ddd;
    text-decoration: none;
    padding: 15px 10px;
    font-size: 13px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #333;
    color: #c4a77d;
}

/* MAIN CONTENT */

.main-content {
    margin-left: 250px;
    padding: 45px;
}

.page-heading {
    margin-bottom: 30px;
}

.page-heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 35px;
}

.page-heading p {
    color: #888;
    font-size: 13px;
    margin-top: 8px;
}

/* MESSAGES */

.message {
    padding: 14px;
    margin-bottom: 20px;
    font-size: 13px;
    border-radius: 4px;
}

.success {
    background: #e5f7e9;
    color: #237a38;
}

.error {
    background: #ffe5e5;
    color: #b00020;
}

/* TABLE */

.table-container {
    background: white;
    padding: 25px;
    overflow-x: auto;
    box-shadow: 0 5px 25px rgba(0,0,0,0.04);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

th {
    text-align: left;
    padding: 16px 12px;
    background: #faf8f5;
    color: #777;
    font-size: 11px;
    letter-spacing: 1px;
    text-transform: uppercase;
}

td {
    padding: 16px 12px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
    vertical-align: middle;
}

/* CUSTOMER DETAILS */

.customer-name {
    font-weight: 500;
    color: #222;
}

.customer-details {
    color: #888;
    font-size: 11px;
    margin-top: 5px;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 6px 10px;
    font-size: 10px;
    border-radius: 3px;
}

.pending {
    background: #fff1d6;
    color: #9b6900;
}

.processing {
    background: #e3edff;
    color: #2457a6;
}

.shipped {
    background: #eee5ff;
    color: #7040a0;
}

.delivered {
    background: #dff5e5;
    color: #237a38;
}

.cancelled {
    background: #ffe5e5;
    color: #b00020;
}

.unknown {
    background: #eee;
    color: #555;
}

/* UPDATE FORM */

.status-form {
    display: flex;
    align-items: center;
    gap: 7px;
}

.status-form select {
    padding: 8px;
    border: 1px solid #ddd;
    font-family: inherit;
    font-size: 11px;
    background: white;
}

.update-btn {
    padding: 8px 12px;
    background: #171717;
    color: white;
    border: none;
    cursor: pointer;
    font-size: 10px;
}

.update-btn:hover {
    background: #a58b67;
}

/* EMPTY */

.empty {
    text-align: center;
    padding: 40px;
    color: #888;
    font-size: 14px;
}

/* RESPONSIVE */

@media(max-width: 750px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .logo {
        margin-bottom: 20px;
    }

    .main-content {
        margin-left: 0;
        padding: 25px 15px;
    }

    .page-heading h1 {
        font-size: 28px;
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        Fashion<span>Hub</span>
    </div>

    <p>ADMIN MENU</p>

    <a href="admin_dashboard.php">
        Dashboard
    </a>

    <a href="admin_products.php">
        Manage Products
    </a>

    <a href="admin_add_product.php">
        Add Product
    </a>

    <a href="admin_categories.php">
        Manage Categories
    </a>

    <a href="admin_orders.php" class="active">
        Manage Orders
    </a>

    <a href="admin_customers.php">
        Manage Customers
    </a>

    <a href="admin_logout.php">
        Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="page-heading">

        <h1>Manage Orders</h1>

        <p>
            View customer orders and manage order status.
        </p>

    </div>

    <!-- MESSAGES -->

    <?php if ($message !== ''): ?>

        <div class="message <?= e($message_type) ?>">

            <?= e($message) ?>

        </div>

    <?php endif; ?>

    <!-- ORDERS TABLE -->

    <div class="table-container">

        <?php if ($orders->num_rows > 0): ?>

            <table>

                <thead>

                    <tr>

                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Address</th>
                        <th>Payment</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Update Status</th>

                    </tr>

                </thead>

                <tbody>

                    <?php while ($order = $orders->fetch_assoc()): ?>

                        <?php

                        $status = (string)$order['order_status'];

                        $statusClass = strtolower($status);

                        if (!in_array($status, $allowedStatuses, true)) {
                            $statusClass = 'unknown';
                        }

                        ?>

                        <tr>

                            <td>
                                #<?= (int)$order['id'] ?>
                            </td>

                            <td>

                                <div class="customer-name">

                                    <?= e($order['customer_name']) ?>

                                </div>

                                <div class="customer-details">

                                    <?= e($order['email']) ?>

                                </div>

                                <div class="customer-details">

                                    <?= e($order['phone']) ?>

                                </div>

                            </td>

                            <td>

                                <?= e($order['address']) ?>

                                <br>

                                <?= e($order['city']) ?>

                                <br>

                                <?= e($order['postal_code']) ?>

                            </td>

                            <td>

                                <?= e($order['payment_method']) ?>

                            </td>

                            <td>

                                AED <?= number_format(
                                    (float)$order['total_amount'],
                                    2
                                ) ?>

                            </td>

                            <td>

                                <?= e($order['created_at']) ?>

                            </td>

                            <td>

                                <span class="status <?= e($statusClass) ?>">

                                    <?= e($status) ?>

                                </span>

                            </td>

                            <td>

                                <form
                                    method="POST"
                                    action="admin_orders.php"
                                    class="status-form"
                                >

                                    <input
                                        type="hidden"
                                        name="order_token"
                                        value="<?= e($_SESSION['order_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= (int)$order['id'] ?>"
                                    >

                                    <select
                                        name="order_status"
                                        required
                                    >

                                        <?php foreach ($allowedStatuses as $statusOption): ?>

                                            <option
                                                value="<?= e($statusOption) ?>"
                                                <?= $status === $statusOption ? 'selected' : '' ?>
                                            >

                                                <?= e($statusOption) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button
                                        type="submit"
                                        class="update-btn"
                                    >
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">

                No orders found.

            </div>

        <?php endif; ?>

    </div>

</div>

</body>

</html>

<?php

$orders->free();
$conn->close();

?>
```