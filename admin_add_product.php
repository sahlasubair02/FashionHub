```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// CHECK ADMIN LOGIN
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// CREATE CSRF TOKEN
if (
    !isset($_SESSION['add_product_token']) ||
    !is_string($_SESSION['add_product_token']) ||
    strlen($_SESSION['add_product_token']) !== 64
) {
    $_SESSION['add_product_token'] = bin2hex(random_bytes(32));
}

// INITIALIZE VARIABLES
$errors = [];

$product_name = "";
$category_id = "";
$price = "";
$stock = "";
$description = "";

// FETCH CATEGORIES
$categories = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

// HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFY CSRF TOKEN
    $token = $_POST['add_product_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['add_product_token'], $token)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    // GET FORM DATA
    $product_name = $_POST['product_name'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!is_string($product_name) || !is_string($description)) {
        $product_name = "";
        $description = "";
        $errors[] = "Invalid product information.";
    } else {
        $product_name = trim($product_name);
        $description = trim($description);
    }

    $category_id = filter_input(
        INPUT_POST,
        'category_id',
        FILTER_VALIDATE_INT
    );

    $priceInput = $_POST['price'] ?? '';
    $stockInput = $_POST['stock'] ?? '';

    // VALIDATE PRICE AND STOCK INPUT TYPES
    if (!is_string($priceInput)) {
        $priceInput = '';
    }

    if (!is_string($stockInput)) {
        $stockInput = '';
    }

    $priceInput = trim($priceInput);
    $stockInput = trim($stockInput);

    // VALIDATE PRODUCT NAME
    if (
        $product_name === '' ||
        strlen($product_name) > 255
    ) {
        $errors[] = "Please enter a valid product name.";
    }

    // VALIDATE CATEGORY
    if (!$category_id || $category_id < 1) {
        $errors[] = "Please select a valid category.";
    }

    // VALIDATE PRICE
    if (
        $priceInput === '' ||
        !is_numeric($priceInput) ||
        !is_finite((float)$priceInput) ||
        (float)$priceInput < 0 ||
        (float)$priceInput > 99999999.99
    ) {
        $errors[] = "Please enter a valid price.";
    } else {
        $price = (float)$priceInput;
    }

    // VALIDATE STOCK
    if (
        $stockInput === '' ||
        !preg_match('/^\d+$/', $stockInput) ||
        (float)$stockInput > 2147483647
    ) {
        $errors[] = "Please enter a valid stock quantity.";
    } else {
        $stock = (int)$stockInput;
    }

    // VALIDATE DESCRIPTION
    if (strlen($description) > 10000) {
        $errors[] = "Description is too long.";
    }

    // CHECK CATEGORY EXISTS
    if (empty($errors)) {

        $categoryCheck = $conn->prepare("
            SELECT id
            FROM categories
            WHERE id = ?
        ");

        $categoryCheck->bind_param("i", $category_id);
        $categoryCheck->execute();

        if ($categoryCheck->get_result()->num_rows === 0) {
            $errors[] = "Selected category does not exist.";
        }

        $categoryCheck->close();
    }

    // INITIALIZE IMAGE
    $image = "";
    $newImagePath = null;

    // HANDLE IMAGE UPLOAD
    if (
        empty($errors) &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

            $errors[] = "Image upload failed.";

        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

            $errors[] = "Image must be smaller than 5 MB.";

        } elseif (!is_uploaded_file($_FILES['image']['tmp_name'])) {

            $errors[] = "Invalid image upload.";

        } else {

            $imageInfo = getimagesize($_FILES['image']['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if ($imageInfo === false) {

                $errors[] = "Please upload a valid image.";

            } else {

                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                $mimeType = finfo_file(
                    $finfo,
                    $_FILES['image']['tmp_name']
                );

                finfo_close($finfo);

                if (
                    !isset($allowedTypes[$mimeType]) ||
                    $imageInfo['mime'] !== $mimeType
                ) {

                    $errors[] = "Only JPG, PNG and WEBP images are allowed.";

                } else {

                    $uploadDir = __DIR__ . "/uploads/";

                    if (
                        !is_dir($uploadDir) &&
                        !mkdir($uploadDir, 0755, true)
                    ) {

                        $errors[] = "Unable to create uploads folder.";

                    } elseif (!is_writable($uploadDir)) {

                        $errors[] = "Uploads folder is not writable.";

                    } else {

                        $filename = bin2hex(random_bytes(16))
                            . "." . $allowedTypes[$mimeType];

                        $destination = $uploadDir . $filename;

                        if (
                            move_uploaded_file(
                                $_FILES['image']['tmp_name'],
                                $destination
                            )
                        ) {

                            $image = $filename;
                            $newImagePath = $destination;

                        } else {

                            $errors[] = "Unable to save uploaded image.";
                        }
                    }
                }
            }
        }
    }

    // INSERT PRODUCT INTO DATABASE
    if (empty($errors)) {

        $stmt = $conn->prepare("
            INSERT INTO products
            (
                product_name,
                category_id,
                price,
                stock,
                description,
                image
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        try {

            $stmt->bind_param(
                "sidiss",
                $product_name,
                $category_id,
                $price,
                $stock,
                $description,
                $image
            );

            $stmt->execute();

            $stmt->close();

            // INVALIDATE TOKEN
            $_SESSION['add_product_token'] = bin2hex(random_bytes(32));

            header("Location: admin_products.php?added=1");
            exit();

        } catch (mysqli_sql_exception $e) {

            error_log("Product insertion error: " . $e->getMessage());

            if ($stmt) {
                $stmt->close();
            }

            // REMOVE UPLOADED IMAGE IF INSERT FAILS
            if (
                $newImagePath !== null &&
                is_file($newImagePath)
            ) {
                unlink($newImagePath);
            }

            $errors[] = "Unable to add product.";
        }
    }
}

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Product | FashionHub Admin</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    padding: 30px;
}

.container {
    max-width: 750px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

h1 {
    margin-bottom: 25px;
    color: #222;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #333;
    text-decoration: none;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

input,
select,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

textarea {
    resize: vertical;
    min-height: 120px;
}

button {
    background: #222;
    color: white;
    padding: 13px 25px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #444;
}

.message {
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.error {
    background: #ffe5e5;
    color: #b00020;
}

</style>

</head>

<body>

<div class="container">

<a href="admin_products.php" class="back">
    ← Back to Products
</a>

<h1>Add New Product</h1>

<!-- ERROR MESSAGES -->

<?php if (!empty($errors)): ?>

    <div class="message error">

        <?php foreach ($errors as $error): ?>

            <p><?= e($error) ?></p>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

    <input
        type="hidden"
        name="add_product_token"
        value="<?= e($_SESSION['add_product_token']) ?>"
    >

    <!-- PRODUCT NAME -->

    <div class="form-group">

        <label>Product Name</label>

        <input
            type="text"
            name="product_name"
            maxlength="255"
            value="<?= e($product_name) ?>"
            required
        >

    </div>

    <!-- CATEGORY -->

    <div class="form-group">

        <label>Category</label>

        <select name="category_id" required>

            <option value="">Select Category</option>

            <?php while ($category = $categories->fetch_assoc()): ?>

                <option
                    value="<?= (int)$category['id'] ?>"
                    <?= ((int)$category_id === (int)$category['id']) ? 'selected' : '' ?>
                >
                    <?= e($category['category_name']) ?>
                </option>

            <?php endwhile; ?>

        </select>

    </div>

    <!-- PRICE -->

    <div class="form-group">

        <label>Price (AED)</label>

        <input
            type="number"
            name="price"
            min="0"
            max="99999999.99"
            step="0.01"
            value="<?= e($price) ?>"
            required
        >

    </div>

    <!-- STOCK -->

    <div class="form-group">

        <label>Stock Quantity</label>

        <input
            type="number"
            name="stock"
            min="0"
            step="1"
            value="<?= e($stock) ?>"
            required
        >

    </div>

    <!-- DESCRIPTION -->

    <div class="form-group">

        <label>Description</label>

        <textarea
            name="description"
            maxlength="10000"
        ><?= e($description) ?></textarea>

    </div>

    <!-- IMAGE -->

    <div class="form-group">

        <label>Product Image</label>

        <input
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        >

        <small>
            Maximum size: 5 MB. Allowed formats: JPG, PNG and WEBP.
        </small>

    </div>

    <button type="submit">
        Add Product
    </button>

</form>

</div>

</body>
</html>
```