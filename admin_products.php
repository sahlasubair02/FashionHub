```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// ADMIN LOGIN CHECK
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// CREATE CSRF TOKEN
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    strlen($_SESSION['csrf_token']) !== 64
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// SUCCESS AND ERROR MESSAGES
$successMessage = "";
$errorMessage = "";

if (isset($_GET['added'])) {
    $successMessage = "Product added successfully!";
} elseif (isset($_GET['updated'])) {
    $successMessage = "Product updated successfully!";
} elseif (isset($_GET['deleted'])) {
    $successMessage = "Product deleted successfully!";
}

if (
    isset($_GET['delete_error']) &&
    $_GET['delete_error'] === 'ordered'
) {
    $errorMessage = "This product cannot be deleted because it is associated with existing orders.";
}

// FETCH PRODUCTS
$stmt = $conn->prepare("
    SELECT
        p.id,
        p.product_name,
        p.category_id,
        p.price,
        p.stock,
        p.image,
        c.category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    ORDER BY p.id DESC
");

$stmt->execute();

$products = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Products | FashionHub Admin</title>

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
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 20px;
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

/* ADD BUTTON */

.add-btn {
    background: #171717;
    color: white;
    padding: 13px 22px;
    text-decoration: none;
    font-size: 12px;
    letter-spacing: 1px;
    white-space: nowrap;
}

.add-btn:hover {
    background: #a58b67;
}

/* MESSAGES */

.success {
    background: #e5f7e9;
    color: #237a38;
    padding: 14px;
    margin-bottom: 20px;
    font-size: 13px;
}

.error {
    background: #ffe5e5;
    color: #b00020;
    padding: 14px;
    margin-bottom: 20px;
    font-size: 13px;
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
    min-width: 850px;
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
    padding: 15px 12px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

.product-image {
    width: 65px;
    height: 75px;
    object-fit: cover;
    background: #f5f1eb;
}

.no-image {
    color: #999;
    font-size: 11px;
}

/* ACTION BUTTONS */

.actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.actions form {
    margin: 0;
}

.edit-btn,
.delete-btn {
    display: inline-block;
    padding: 8px 13px;
    border: none;
    text-decoration: none;
    font-family: inherit;
    font-size: 11px;
    cursor: pointer;
}

.edit-btn {
    background: #171717;
    color: white;
}

.edit-btn:hover {
    background: #a58b67;
}

.delete-btn {
    background: #ffe5e5;
    color: #b00020;
}

.delete-btn:hover {
    background: #b00020;
    color: white;
}

.empty-message {
    text-align: center;
    padding: 35px;
    color: #888;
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

    .page-heading {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-heading h1 {
        font-size: 28px;
    }

    .table-container {
        padding: 12px;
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

    <a href="admin_dashboard.php">
        Dashboard
    </a>

    <a href="admin_products.php" class="active">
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

    <a href="admin_logout.php">
        Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="page-heading">

        <div>

            <h1>Manage Products</h1>

            <p>View, edit and manage your store products.</p>

        </div>

        <a href="admin_add_product.php" class="add-btn">
            + ADD NEW PRODUCT
        </a>

    </div>

    <!-- SUCCESS MESSAGE -->

    <?php if ($successMessage !== ""): ?>

        <div class="success">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>

    <!-- ERROR MESSAGE -->

    <?php if ($errorMessage !== ""): ?>

        <div class="error">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>

    <!-- PRODUCTS TABLE -->

    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if ($products->num_rows > 0): ?>

                    <?php while ($product = $products->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= (int)$product['id'] ?>
                            </td>

                            <td>

                                <?php if (!empty($product['image'])): ?>

                                    <img
                                        src="uploads/<?= rawurlencode(basename($product['image'])) ?>"
                                        class="product-image"
                                        alt="<?= e($product['product_name']) ?>"
                                    >

                                <?php else: ?>

                                    <span class="no-image">
                                        No Image
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e($product['product_name']) ?>
                            </td>

                            <td>
                                <?= e($product['category_name'] ?? 'Uncategorized') ?>
                            </td>

                            <td>
                                AED <?= number_format((float)$product['price'], 2) ?>
                            </td>

                            <td>
                                <?= (int)$product['stock'] ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        href="admin_edit_product.php?id=<?= (int)$product['id'] ?>"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="admin_delete_product.php"
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this product?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$product['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-btn"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="empty-message">
                            No products found.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>

<?php

$stmt->close();
$conn->close();

?>
```