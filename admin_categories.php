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

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CREATE CSRF TOKEN
if (
    empty($_SESSION['category_token']) ||
    !is_string($_SESSION['category_token'])
) {
    $_SESSION['category_token'] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";
$form_name = "";
$editCategory = null;
$editing_id = 0;

// RESTORE SUCCESS MESSAGE
if (isset($_SESSION['category_message'])) {

    $message = $_SESSION['category_message'];
    $message_type = $_SESSION['category_message_type'] ?? 'success';

    unset($_SESSION['category_message']);
    unset($_SESSION['category_message_type']);
}

// HANDLE FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFY CSRF TOKEN
    $token = $_POST['category_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['category_token'], $token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    $action = $_POST['action'] ?? '';

    try {

        // ADD OR EDIT CATEGORY
        if ($action === 'add' || $action === 'edit') {

            $category_name = $_POST['category_name'] ?? '';

            if (!is_string($category_name)) {
                $category_name = '';
            }

            $category_name = trim($category_name);
            $form_name = $category_name;

            if ($action === 'edit') {

                $editing_id = filter_input(
                    INPUT_POST,
                    'category_id',
                    FILTER_VALIDATE_INT
                );
            }

            // VALIDATE CATEGORY NAME
            if (
                $category_name === '' ||
                mb_strlen($category_name) > 100
            ) {

                $message = "Please enter a category name between 1 and 100 characters.";
                $message_type = "error";

            } elseif (
                $action === 'edit' &&
                (!$editing_id || $editing_id < 1)
            ) {

                $message = "Invalid category ID.";
                $message_type = "error";

            } else {

                // CHECK DUPLICATE CATEGORY
                if ($action === 'add') {

                    $stmt = $conn->prepare("
                        SELECT id
                        FROM categories
                        WHERE LOWER(category_name) = LOWER(?)
                        LIMIT 1
                    ");

                    $stmt->bind_param("s", $category_name);

                } else {

                    $stmt = $conn->prepare("
                        SELECT id
                        FROM categories
                        WHERE LOWER(category_name) = LOWER(?)
                        AND id != ?
                        LIMIT 1
                    ");

                    $stmt->bind_param(
                        "si",
                        $category_name,
                        $editing_id
                    );
                }

                $stmt->execute();

                $duplicate = $stmt->get_result()->num_rows > 0;

                $stmt->close();

                if ($duplicate) {

                    $message = "This category already exists.";
                    $message_type = "error";

                } elseif ($action === 'add') {

                    // INSERT CATEGORY
                    $stmt = $conn->prepare("
                        INSERT INTO categories (category_name)
                        VALUES (?)
                    ");

                    $stmt->bind_param("s", $category_name);
                    $stmt->execute();
                    $stmt->close();

                    $message = "Category added successfully!";
                    $message_type = "success";

                    $form_name = "";

                } else {

                    // UPDATE CATEGORY
                    $stmt = $conn->prepare("
                        UPDATE categories
                        SET category_name = ?
                        WHERE id = ?
                    ");

                    $stmt->bind_param(
                        "si",
                        $category_name,
                        $editing_id
                    );

                    $stmt->execute();

                    if ($stmt->affected_rows >= 0) {

                        $message = "Category updated successfully!";
                        $message_type = "success";

                        $form_name = "";

                    }

                    $stmt->close();
                }
            }

        }

        // DELETE CATEGORY
        elseif ($action === 'delete') {

            $category_id = filter_input(
                INPUT_POST,
                'category_id',
                FILTER_VALIDATE_INT
            );

            if (!$category_id || $category_id < 1) {

                $message = "Invalid category.";
                $message_type = "error";

            } else {

                // USE TRANSACTION TO PREVENT RACE CONDITIONS
                $conn->begin_transaction();

                try {

                    // LOCK CATEGORY ROW
                    $stmt = $conn->prepare("
                        SELECT id
                        FROM categories
                        WHERE id = ?
                        FOR UPDATE
                    ");

                    $stmt->bind_param("i", $category_id);
                    $stmt->execute();

                    $categoryExists = $stmt->get_result()->num_rows > 0;

                    $stmt->close();

                    if (!$categoryExists) {

                        $conn->rollback();

                        $message = "Category not found.";
                        $message_type = "error";

                    } else {

                        // CHECK ASSIGNED PRODUCTS
                        $stmt = $conn->prepare("
                            SELECT COUNT(*) AS total
                            FROM products
                            WHERE category_id = ?
                        ");

                        $stmt->bind_param("i", $category_id);
                        $stmt->execute();

                        $product_count = (int)$stmt
                            ->get_result()
                            ->fetch_assoc()['total'];

                        $stmt->close();

                        if ($product_count > 0) {

                            $conn->rollback();

                            $message = "Cannot delete this category because products are assigned to it.";
                            $message_type = "error";

                        } else {

                            // DELETE CATEGORY
                            $stmt = $conn->prepare("
                                DELETE FROM categories
                                WHERE id = ?
                            ");

                            $stmt->bind_param("i", $category_id);
                            $stmt->execute();

                            $deleted = $stmt->affected_rows === 1;

                            $stmt->close();

                            if ($deleted) {

                                $conn->commit();

                                $message = "Category deleted successfully!";
                                $message_type = "success";

                            } else {

                                $conn->rollback();

                                $message = "Category could not be deleted.";
                                $message_type = "error";

                            }
                        }
                    }

                } catch (Throwable $e) {

                    $conn->rollback();

                    throw $e;
                }
            }

        } else {

            $message = "Invalid action.";
            $message_type = "error";

        }

    } catch (Throwable $e) {

        error_log("Category management error: " . $e->getMessage());

        $message = "Something went wrong. Please try again.";
        $message_type = "error";
    }

    // REDIRECT AFTER SUCCESS
    if ($message_type === "success") {

        $_SESSION['category_message'] = $message;
        $_SESSION['category_message_type'] = "success";

        // REGENERATE CSRF TOKEN
        $_SESSION['category_token'] = bin2hex(random_bytes(32));

        header("Location: admin_categories.php");
        exit();
    }

    // KEEP EDIT MODE AFTER VALIDATION ERROR
    if ($action === 'edit' && $editing_id > 0) {
        $_GET['edit'] = $editing_id;
    }
}

// FETCH EDIT CATEGORY
if (isset($_GET['edit'])) {

    $edit_id = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    if ($edit_id && $edit_id > 0) {

        try {

            $stmt = $conn->prepare("
                SELECT id, category_name
                FROM categories
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $edit_id);
            $stmt->execute();

            $editCategory = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (!$editCategory) {

                $message = "Category not found.";
                $message_type = "error";
            }

        } catch (Throwable $e) {

            error_log("Category fetch error: " . $e->getMessage());

            $message = "Unable to load category.";
            $message_type = "error";
        }
    }
}

// FETCH CATEGORIES
try {

    $categories = $conn->query("
        SELECT
            categories.id,
            categories.category_name,
            COUNT(products.id) AS product_count
        FROM categories
        LEFT JOIN products
            ON categories.id = products.category_id
        GROUP BY categories.id, categories.category_name
        ORDER BY categories.id DESC
    ");

} catch (Throwable $e) {

    error_log("Category listing error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to fetch categories.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Categories | FashionHub Admin</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f3ef;
    color: #222;
}

.sidebar {
    width: 240px;
    height: 100vh;
    background: #171717;
    color: white;
    position: fixed;
    padding: 30px 20px;
    overflow-y: auto;
}

.sidebar h2 {
    margin-bottom: 40px;
    letter-spacing: 2px;
}

.sidebar a {
    display: block;
    color: #ddd;
    text-decoration: none;
    padding: 13px 10px;
    margin-bottom: 8px;
    border-radius: 4px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #333;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 35px;
}

h1 {
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.card h2 {
    margin-bottom: 20px;
    font-size: 20px;
}

input[type="text"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    margin-bottom: 15px;
}

button {
    padding: 11px 18px;
    background: #171717;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

button:hover {
    background: #444;
}

.delete-btn {
    background: #a52a2a;
}

.delete-btn:hover {
    background: #7d1f1f;
}

.edit-btn {
    background: #a58b67;
    color: white;
    padding: 9px 13px;
    text-decoration: none;
    border-radius: 4px;
    font-size: 13px;
}

.edit-btn:hover {
    background: #806746;
}

.cancel-btn {
    display: inline-block;
    padding: 11px 18px;
    background: #777;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    margin-left: 8px;
}

.message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 4px;
}

.success {
    background: #d8f0df;
    color: #176b35;
}

.error {
    background: #f8dddd;
    color: #9b2222;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #f5f3ef;
}

.actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.actions form {
    margin: 0;
}

.empty {
    padding: 20px;
    color: #777;
    text-align: center;
}

@media (max-width: 768px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .sidebar h2 {
        margin-bottom: 15px;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

}

</style>

</head>

<body>

<div class="sidebar">

    <h2>FASHIONHUB</h2>

    <a href="admin_dashboard.php">Dashboard</a>
    <a href="admin_products.php">Manage Products</a>
    <a href="admin_orders.php">Manage Orders</a>
    <a href="admin_categories.php" class="active">Manage Categories</a>
    <a href="admin_customers.php">Manage Customers</a>
    <a href="admin_logout.php">Logout</a>

</div>

<div class="main">

    <h1>Manage Categories</h1>

    <?php if ($message !== ''): ?>

        <div class="message <?= e($message_type) ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <!-- ADD / EDIT CATEGORY -->

    <div class="card">

        <h2>
            <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
        </h2>

        <form method="POST" action="admin_categories.php">

            <input
                type="hidden"
                name="category_token"
                value="<?= e($_SESSION['category_token']) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editCategory ? 'edit' : 'add' ?>"
            >

            <?php if ($editCategory): ?>

                <input
                    type="hidden"
                    name="category_id"
                    value="<?= (int)$editCategory['id'] ?>"
                >

            <?php endif; ?>

            <input
                type="text"
                name="category_name"
                placeholder="Enter category name"
                maxlength="100"
                value="<?= e($form_name !== '' ? $form_name : ($editCategory['category_name'] ?? '')) ?>"
                required
            >

            <button type="submit">
                <?= $editCategory ? 'Update Category' : 'Add Category' ?>
            </button>

            <?php if ($editCategory): ?>

                <a href="admin_categories.php" class="cancel-btn">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>

    <!-- CATEGORY TABLE -->

    <div class="card">

        <h2>Existing Categories</h2>

        <?php if ($categories->num_rows > 0): ?>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Category Name</th>
                            <th>Products</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?= (int)$category['id'] ?>
                                </td>

                                <td>
                                    <?= e($category['category_name']) ?>
                                </td>

                                <td>
                                    <?= (int)$category['product_count'] ?>
                                </td>

                                <td>

                                    <div class="actions">

                                        <a
                                            href="admin_categories.php?edit=<?= (int)$category['id'] ?>"
                                            class="edit-btn"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="admin_categories.php"
                                            onsubmit="return confirm('Are you sure you want to delete this category?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="category_token"
                                                value="<?= e($_SESSION['category_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="category_id"
                                                value="<?= (int)$category['id'] ?>"
                                            >

                                            <button type="submit" class="delete-btn">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No categories found. Add your first category!
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php

$categories->free();
$conn->close();

?>
```