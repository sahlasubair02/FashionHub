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

// DEFAULT DATE RANGE
$start_date = date('Y-m-01');
$end_date = date('Y-m-d');

// VALIDATE SELECTED DATES
if (isset($_GET['start_date'], $_GET['end_date'])) {

    $input_start = $_GET['start_date'];
    $input_end = $_GET['end_date'];

    $valid_start = DateTime::createFromFormat('!Y-m-d', $input_start);
    $valid_end = DateTime::createFromFormat('!Y-m-d', $input_end);

    $start_errors = DateTime::getLastErrors();

    $valid_start_date = (
        $valid_start !== false &&
        ($start_errors === false ||
         ($start_errors['warning_count'] === 0 &&
          $start_errors['error_count'] === 0)) &&
        $valid_start->format('Y-m-d') === $input_start
    );

    $end_errors = DateTime::getLastErrors();

    $valid_end_date = (
        $valid_end !== false &&
        ($end_errors === false ||
         ($end_errors['warning_count'] === 0 &&
          $end_errors['error_count'] === 0)) &&
        $valid_end->format('Y-m-d') === $input_end
    );

    if (
        $valid_start_date &&
        $valid_end_date &&
        $input_start <= $input_end
    ) {
        $start_date = $input_start;
        $end_date = $input_end;
    }
}

// DATE RANGE BOUNDARIES
$start_datetime = $start_date . " 00:00:00";

$end_datetime = date(
    'Y-m-d H:i:s',
    strtotime($end_date . ' +1 day')
);

// INITIALIZE REPORT DATA
$total_orders = 0;
$total_revenue = 0;
$average_order = 0;
$total_items = 0;

$best_products = null;
$orders = null;

try {

    // SALES SUMMARY
    $summary_sql = "
        SELECT
            COUNT(*) AS total_orders,
            COALESCE(SUM(total_amount), 0) AS total_revenue,
            COALESCE(AVG(total_amount), 0) AS average_order
        FROM orders
        WHERE created_at >= ?
        AND created_at < ?
        AND order_status != 'Cancelled'
    ";

    $stmt = $conn->prepare($summary_sql);

    $stmt->bind_param(
        "ss",
        $start_datetime,
        $end_datetime
    );

    $stmt->execute();

    $summary = $stmt->get_result()->fetch_assoc();

    $total_orders = (int)$summary['total_orders'];
    $total_revenue = (float)$summary['total_revenue'];
    $average_order = (float)$summary['average_order'];

    $stmt->close();


    // TOTAL ITEMS SOLD
    $items_sql = "
        SELECT
            COALESCE(SUM(oi.quantity), 0) AS total_items
        FROM order_items oi
        INNER JOIN orders o
            ON oi.order_id = o.id
        WHERE o.created_at >= ?
        AND o.created_at < ?
        AND o.order_status != 'Cancelled'
    ";

    $stmt = $conn->prepare($items_sql);

    $stmt->bind_param(
        "ss",
        $start_datetime,
        $end_datetime
    );

    $stmt->execute();

    $items_result = $stmt->get_result()->fetch_assoc();

    $total_items = (int)$items_result['total_items'];

    $stmt->close();


    // BEST-SELLING PRODUCTS
    $best_sql = "
        SELECT
            oi.product_name,
            SUM(oi.quantity) AS total_sold
        FROM order_items oi
        INNER JOIN orders o
            ON oi.order_id = o.id
        WHERE o.created_at >= ?
        AND o.created_at < ?
        AND o.order_status != 'Cancelled'
        GROUP BY oi.product_name
        ORDER BY total_sold DESC
        LIMIT 10
    ";

    $stmt = $conn->prepare($best_sql);

    $stmt->bind_param(
        "ss",
        $start_datetime,
        $end_datetime
    );

    $stmt->execute();

    $best_products = $stmt->get_result();

    $stmt->close();


    // ORDERS DURING SELECTED PERIOD
    $orders_sql = "
        SELECT
            id,
            customer_name,
            total_amount,
            order_status,
            created_at
        FROM orders
        WHERE created_at >= ?
        AND created_at < ?
        ORDER BY created_at DESC
    ";

    $stmt = $conn->prepare($orders_sql);

    $stmt->bind_param(
        "ss",
        $start_datetime,
        $end_datetime
    );

    $stmt->execute();

    $orders = $stmt->get_result();

    $stmt->close();

} catch (Throwable $error) {

    error_log(
        "Admin sales report error: " . $error->getMessage()
    );

    http_response_code(500);

    exit("Unable to generate sales report. Please try again later.");

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales Reports | FashionHub Admin</title>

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

.sidebar {
    width: 250px;
    height: 100vh;
    background: #171717;
    color: white;
    position: fixed;
    padding: 30px 20px;
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    margin-bottom: 40px;
}

.logo span {
    color: #c5a46d;
}

.sidebar a {
    display: block;
    color: #ddd;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 8px;
    border-radius: 5px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #c5a46d;
    color: #171717;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.header {
    margin-bottom: 30px;
}

.header h1 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    margin-bottom: 8px;
}

.header p {
    color: #777;
    font-size: 14px;
}

.filter-box {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
}

.filter-box form {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
}

.filter-box label {
    display: block;
    font-size: 13px;
    margin-bottom: 7px;
}

.filter-box input {
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-family: inherit;
}

button {
    padding: 12px 22px;
    border: none;
    background: #171717;
    color: white;
    cursor: pointer;
    border-radius: 5px;
    font-family: inherit;
}

button:hover {
    background: #c5a46d;
    color: #171717;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border-left: 4px solid #c5a46d;
}

.stat-card p {
    color: #777;
    font-size: 13px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 25px;
    font-weight: 600;
}

.section {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    overflow-x: auto;
}

.section h2 {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

th {
    background: #f6f4f0;
    font-weight: 600;
}

.status {
    padding: 5px 10px;
    border-radius: 20px;
    background: #eee;
    font-size: 11px;
}

.back-link {
    display: inline-block;
    margin-top: 20px;
    color: #8d6c36;
    text-decoration: none;
    font-size: 14px;
}

@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 700px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media print {
    .sidebar,
    .filter-box,
    .back-link {
        display: none;
    }

    .main {
        margin: 0;
        padding: 10px;
    }

    body {
        background: white;
    }
}

</style>

</head>

<body>

<div class="sidebar">

    <div class="logo">Fashion<span>Hub</span></div>

    <a href="admin_dashboard.php">Dashboard</a>
    <a href="admin_products.php">Products</a>
    <a href="admin_categories.php">Categories</a>
    <a href="admin_orders.php">Orders</a>
    <a href="admin_customers.php">Customers</a>
    <a href="admin_sales_report.php" class="active">Sales Reports</a>
    <a href="admin_logout.php">Logout</a>

</div>

<div class="main">

    <div class="header">

        <h1>Sales Reports</h1>

        <p>Track your store's sales and business performance.</p>

    </div>

    <div class="filter-box">

        <form method="GET" action="admin_sales_report.php">

            <div>
                <label>Start Date</label>
                <input
                    type="date"
                    name="start_date"
                    value="<?php echo htmlspecialchars($start_date); ?>"
                    required
                >
            </div>

            <div>
                <label>End Date</label>
                <input
                    type="date"
                    name="end_date"
                    value="<?php echo htmlspecialchars($end_date); ?>"
                    required
                >
            </div>

            <button type="submit">Generate Report</button>

            <button type="button" onclick="window.print()">
                Print Report
            </button>

        </form>

    </div>

    <div class="stats">

        <div class="stat-card">
            <p>Total Revenue</p>
            <h2>AED <?php echo number_format($total_revenue, 2); ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Orders</p>
            <h2><?php echo $total_orders; ?></h2>
        </div>

        <div class="stat-card">
            <p>Items Sold</p>
            <h2><?php echo $total_items; ?></h2>
        </div>

        <div class="stat-card">
    <p>Average Order Value</p>
    <h2>
        AED <?php echo number_format($average_order, 2); ?>
    </h2>
</div>

    </div>

    <div class="section">

        <h2>Best-Selling Products</h2>

        <table>

            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Quantity Sold</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($best_products->num_rows > 0): ?>

                    <?php while ($product = $best_products->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($product['product_name']); ?>
                            </td>

                            <td>
                                <?php echo (int)$product['total_sold']; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="2">No sales found for this period.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="section">

        <h2>Orders During Selected Period</h2>

        <table>

            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Details</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($orders->num_rows > 0): ?>

                    <?php while ($order = $orders->fetch_assoc()): ?>

                        <tr>

                            <td>#<?php echo (int)$order['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($order['customer_name']); ?>
                            </td>

                            <td>
                               AED <?php echo number_format((float)$order['total_amount'], 2); ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?php echo htmlspecialchars($order['order_status']); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                            </td>

                            <td>
                                <a href="admin_order_details.php?id=<?php echo (int)$order['id']; ?>">
                                    View
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">No orders found for this period.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <a href="admin_dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>