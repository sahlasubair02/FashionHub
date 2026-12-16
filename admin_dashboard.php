
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// ADMIN LOGIN CHECK
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// INITIALIZE STATISTICS
$totalProducts = 0;
$totalCategories = 0;
$totalOrders = 0;
$totalCustomers = 0;
$recentProducts = false;

try {

    // FETCH TOTAL PRODUCTS
    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM products
    ");

    $totalProducts = (int)$result->fetch_assoc()['total'];
    $result->free();

    // FETCH TOTAL CATEGORIES
    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM categories
    ");

    $totalCategories = (int)$result->fetch_assoc()['total'];
    $result->free();

    // FETCH TOTAL ORDERS
    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM orders
    ");

    $totalOrders = (int)$result->fetch_assoc()['total'];
    $result->free();

    // FETCH TOTAL CUSTOMERS
    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM users
    ");

    $totalCustomers = (int)$result->fetch_assoc()['total'];
    $result->free();

    // FETCH RECENT PRODUCTS
    $recentProducts = $conn->query("
        SELECT
            id,
            product_name,
            price,
            stock
        FROM products
        ORDER BY id DESC
        LIMIT 5
    ");

} catch (Throwable $e) {

    error_log("Admin dashboard error: " . $e->getMessage());

    $conn->close();

    http_response_code(500);

    exit("Unable to load dashboard. Please try again later.");

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | FashionHub</title>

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

.heading {
    margin-bottom: 35px;
}

.heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 35px;
}

.heading p {
    color: #888;
    font-size: 13px;
    margin-top: 8px;
}

/* STATISTICS */

.stats-container {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 40px;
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
    margin-bottom: 15px;
}

.stat-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
}

/* RECENT PRODUCTS */

.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    margin-bottom: 20px;
}

.table-container {
    background: white;
    padding: 25px;
    overflow-x: auto;
    box-shadow: 0 5px 25px rgba(0,0,0,0.04);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 500px;
}

th {
    background: #faf8f5;
    color: #777;
    text-align: left;
    padding: 15px;
    font-size: 11px;
    letter-spacing: 1px;
    text-transform: uppercase;
}

td {
    padding: 15px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

.empty-message {
    text-align: center;
    padding: 25px;
    color: #888;
}

.view-btn {
    display: inline-block;
    margin-top: 20px;
    background: #171717;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
    font-size: 12px;
}

.view-btn:hover {
    background: #a58b67;
}

/* RESPONSIVE */

@media(max-width: 1100px) {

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

    .stats-container {
        grid-template-columns: 1fr;
    }

    .heading h1 {
        font-size: 28px;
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

    <p>ADMIN PANEL</p>

    <a href="admin_dashboard.php" class="active">
        Dashboard
    </a>

    <a href="admin_products.php">
        Manage Products
    </a>

    <a href="admin_add_product.php">
        Add Product
    </a>

    <a href="admin_categories.php">
        Categories
    </a>

    <a href="admin_orders.php">
        Orders
    </a>

    <a href="admin_customers.php">
        Manage Customers
    </a>
    <a href="admin_sales_report.php">
    Sales Reports
</a>

    <a href="admin_logout.php">
        Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="heading">

        <h1>Dashboard</h1>

        <p>Welcome to FashionHub Admin Panel.</p>

    </div>

    <!-- STATISTICS -->

    <div class="stats-container">

        <div class="stat-card">

            <p>TOTAL PRODUCTS</p>

            <h2>
                <?php echo $totalProducts; ?>
            </h2>

        </div>

        <div class="stat-card">

            <p>TOTAL CATEGORIES</p>

            <h2>
                <?php echo $totalCategories; ?>
            </h2>

        </div>

        <div class="stat-card">

            <p>TOTAL ORDERS</p>

            <h2>
                <?php echo $totalOrders; ?>
            </h2>

        </div>

        <div class="stat-card">

            <p>TOTAL CUSTOMERS</p>

            <h2>
                <?php echo $totalCustomers; ?>
            </h2>

        </div>

    </div>

    <!-- RECENT PRODUCTS -->

    <h2 class="section-title">
        Recent Products
    </h2>

    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>Product Name</th>
                    <th>Price</th>
                    <th>Stock</th>
                </tr>

            </thead>

            <tbody>

                <?php if ($recentProducts && $recentProducts->num_rows > 0): ?>

                    <?php while ($product = $recentProducts->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo e($product['product_name']); ?>
                            </td>

                            <td>
                                AED <?php
                                echo number_format(
                                    (float)$product['price'],
                                    2
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo (int)$product['stock']; ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="3" class="empty-message">
                            No products available.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

        <a href="admin_products.php" class="view-btn">
            VIEW ALL PRODUCTS
        </a>

    </div>

</div>

</body>

</html>

<?php

// CLOSE DATABASE CONNECTION
$conn->close();

?>
