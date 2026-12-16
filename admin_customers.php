<?php

// LOAD SECURE SESSION CONFIGURATION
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

// INITIALIZE CUSTOMER DATA
$customerData = [];

$totalCustomers = 0;
$totalCustomerOrders = 0;
$totalCustomerSpending = 0;

try {

    // FETCH CUSTOMERS
    $stmt = $conn->prepare("
        SELECT
            u.id,
            u.name,
            u.email,
            COUNT(o.id) AS total_orders,
            COALESCE(
                SUM(
                    CASE
                        WHEN o.order_status != 'Cancelled'
                        THEN o.total_amount
                        ELSE 0
                    END
                ),
                0
            ) AS total_spent
        FROM users u
        LEFT JOIN orders o
            ON u.id = o.user_id
        GROUP BY
            u.id,
            u.name,
            u.email
        ORDER BY u.id DESC
    ");

    $stmt->execute();

    $customers = $stmt->get_result();

    // COLLECT CUSTOMER DATA
    while ($customer = $customers->fetch_assoc()) {

        $customerData[] = $customer;

        $totalCustomers++;

        $totalCustomerOrders += (int)$customer['total_orders'];

        $totalCustomerSpending += (float)$customer['total_spent'];

    }

    $stmt->close();

    $conn->close();

} catch (Throwable $e) {

    error_log("Admin customers error: " . $e->getMessage());

    http_response_code(500);

    exit("Unable to load customers. Please try again later.");

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Customers | FashionHub Admin</title>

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
    margin-bottom: 35px;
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

/* CUSTOMER STATISTICS */

.stats-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-left: 4px solid #c4a77d;
    box-shadow: 0 5px 25px rgba(0,0,0,0.04);
}

.stat-card p {
    color: #888;
    font-size: 12px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    overflow-wrap: anywhere;
}

/* TABLE */

.table-container {
    background: white;
    padding: 25px;
    overflow-x: auto;
    box-shadow: 0 5px 25px rgba(0,0,0,0.04);
}

.table-heading {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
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
    padding: 17px 12px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

.customer-name {
    font-weight: 500;
}

.customer-email {
    color: #888;
    font-size: 12px;
}

.customer-id {
    color: #a58b67;
    font-weight: 500;
}

.order-count {
    background: #f5f1eb;
    color: #806746;
    padding: 6px 11px;
    font-size: 11px;
    border-radius: 3px;
    white-space: nowrap;
}

.spent {
    font-weight: 500;
    color: #237a38;
    white-space: nowrap;
}

/* EMPTY */

.empty {
    text-align: center;
    padding: 40px;
    color: #888;
    font-size: 14px;
}

/* RESPONSIVE */

@media(max-width: 1000px) {

    .stats-container {
        grid-template-columns: repeat(2, 1fr);
    }

}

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

    .stats-container {
        grid-template-columns: 1fr;
    }

    .table-container {
        padding: 15px;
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

    <a href="admin_orders.php">
        Manage Orders
    </a>

    <a href="admin_customers.php" class="active">
        Manage Customers
    </a>

    <a href="admin_logout.php">
        Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="page-heading">

        <h1>Manage Customers</h1>

        <p>
            View registered customers and their shopping activity.
        </p>

    </div>

    <!-- STATISTICS -->

    <div class="stats-container">

        <div class="stat-card">

            <p>TOTAL CUSTOMERS</p>

            <h2>
                <?php echo (int)$totalCustomers; ?>
            </h2>

        </div>

        <div class="stat-card">

            <p>TOTAL CUSTOMER ORDERS</p>

            <h2>
                <?php echo (int)$totalCustomerOrders; ?>
            </h2>

        </div>

        <div class="stat-card">

            <p>TOTAL CUSTOMER SPENDING</p>

            <h2>
                AED <?php

                echo number_format(
                    $totalCustomerSpending,
                    2
                );

                ?>
            </h2>

        </div>

    </div>

    <!-- CUSTOMER TABLE -->

    <div class="table-container">

        <h2 class="table-heading">
            Registered Customers
        </h2>

        <?php if (!empty($customerData)): ?>

            <table>

                <thead>

                    <tr>

                        <th>Customer ID</th>

                        <th>Customer Name</th>

                        <th>Email Address</th>

                        <th>Total Orders</th>

                        <th>Total Spent</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($customerData as $customer): ?>

                        <tr>

                            <td class="customer-id">

                                #<?php echo (int)$customer['id']; ?>

                            </td>

                            <td class="customer-name">

                                <?php echo e($customer['name']); ?>

                            </td>

                            <td class="customer-email">

                                <?php echo e($customer['email']); ?>

                            </td>

                            <td>

                                <span class="order-count">

                                    <?php echo (int)$customer['total_orders']; ?>
                                    Orders

                                </span>

                            </td>

                            <td class="spent">

                                AED <?php

                                echo number_format(
                                    (float)$customer['total_spent'],
                                    2
                                );

                                ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">

                No registered customers found.

            </div>

        <?php endif; ?>

    </div>

</div>

</body>

</html>