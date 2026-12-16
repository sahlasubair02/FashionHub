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

// POST REQUEST ONLY
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: admin_products.php");
    exit();
}

// VERIFY CSRF TOKEN
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit("Invalid security token. Please try again.");
}

// VALIDATE PRODUCT ID
$product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    header("Location: admin_products.php?delete_error=invalid");
    exit();
}

try {

    // START TRANSACTION
    $conn->begin_transaction();

    // FETCH AND LOCK PRODUCT
    $stmt = $conn->prepare("
        SELECT image
        FROM products
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $product = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$product) {
        throw new Exception("Product not found.");
    }

    // CHECK WHETHER PRODUCT IS USED IN ORDERS
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM order_items
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $orderData = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ((int)$orderData['total'] > 0) {

        $conn->rollback();
        $conn->close();

        header("Location: admin_products.php?delete_error=ordered");
        exit();
    }

    // DELETE PRODUCT
    $stmt = $conn->prepare("
        DELETE FROM products
        WHERE id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $deleted = ($stmt->affected_rows === 1);

    $stmt->close();

    if (!$deleted) {
        throw new Exception("Product was not deleted.");
    }

    // COMMIT TRANSACTION
    $conn->commit();

    // DELETE IMAGE AFTER DATABASE DELETION
    if (!empty($product['image'])) {

        $imageName = basename($product['image']);

        $imagePath = __DIR__ . "/uploads/" . $imageName;

        if (is_file($imagePath)) {

            if (!unlink($imagePath)) {
                error_log("Unable to delete product image: " . $imagePath);
            }
        }
    }

    $conn->close();

    header("Location: admin_products.php?deleted=1");
    exit();

} catch (Throwable $e) {

    // ROLLBACK ON FAILURE
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        error_log("Product deletion rollback error: " . $rollbackError->getMessage());
    }

    error_log("Product deletion error: " . $e->getMessage());

    $conn->close();

    header("Location: admin_products.php?delete_error=failed");
    exit();
}

?>
```