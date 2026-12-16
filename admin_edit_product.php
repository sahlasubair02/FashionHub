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
    empty($_SESSION['edit_product_token']) ||
    !is_string($_SESSION['edit_product_token'])
) {
    $_SESSION['edit_product_token'] = bin2hex(random_bytes(32));
}

// GET PRODUCT ID
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    http_response_code(400);
    exit("Invalid product ID.");
}

$errors = [];
$success = "";

// FETCH PRODUCT
$stmt = $conn->prepare("
    SELECT *
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$product) {
    http_response_code(404);
    exit("Product not found.");
}

// FETCH CATEGORIES
$categories = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

// INITIAL FORM VALUES
$product_name = $product['product_name'];
$category_id = $product['category_id'];
$price = $product['price'];
$stock = $product['stock'];
$description = $product['description'];
$image = $product['image'];

// HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFY CSRF TOKEN
    $token = $_POST['edit_product_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['edit_product_token'], $token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    // GET FORM DATA
    $product_name = $_POST['product_name'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!is_string($product_name)) {
        $product_name = '';
    }

    if (!is_string($description)) {
        $description = '';
    }

    $product_name = trim($product_name);
    $description = trim($description);

    $category_id = filter_input(
        INPUT_POST,
        'category_id',
        FILTER_VALIDATE_INT
    );

    $priceInput = $_POST['price'] ?? '';
    $stockInput = $_POST['stock'] ?? '';

    // VALIDATE PRODUCT NAME
    if (
        $product_name === '' ||
        mb_strlen($product_name) > 200
    ) {
        $errors[] = "Please enter a valid product name (maximum 200 characters).";
    }

    // VALIDATE CATEGORY
    if (!$category_id || $category_id < 1) {
        $errors[] = "Please select a valid category.";
    }

    // VALIDATE PRICE
    if (
        !is_string($priceInput) ||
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
        !is_string($stockInput) ||
        !preg_match('/^\d+$/', $stockInput) ||
        (float)$stockInput > 2147483647
    ) {
        $errors[] = "Please enter a valid stock quantity.";
    } else {
        $stock = (int)$stockInput;
    }

    // VALIDATE DESCRIPTION
    if (mb_strlen($description) > 10000) {
        $errors[] = "Description is too long.";
    }

    // CHECK CATEGORY EXISTS
    if (empty($errors)) {

        $categoryCheck = $conn->prepare("
            SELECT id
            FROM categories
            WHERE id = ?
            LIMIT 1
        ");

        $categoryCheck->bind_param("i", $category_id);
        $categoryCheck->execute();

        $categoryResult = $categoryCheck->get_result();

        if ($categoryResult->num_rows === 0) {
            $errors[] = "Selected category does not exist.";
        }

        $categoryCheck->close();
    }

    // KEEP CURRENT IMAGE
    $image = $product['image'];
    $newImagePath = null;

    // HANDLE NEW IMAGE UPLOAD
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

            } elseif (
                $imageInfo[0] > 10000 ||
                $imageInfo[1] > 10000
            ) {

                $errors[] = "Image dimensions are too large.";

            } else {

                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                if (!$finfo) {

                    $errors[] = "Unable to validate image format.";

                } else {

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
    }

    // UPDATE PRODUCT
    if (empty($errors)) {

        try {

            $update = $conn->prepare("
                UPDATE products
                SET
                    product_name = ?,
                    category_id = ?,
                    price = ?,
                    stock = ?,
                    description = ?,
                    image = ?
                WHERE id = ?
            ");

            $update->bind_param(
                "sidissi",
                $product_name,
                $category_id,
                $price,
                $stock,
                $description,
                $image,
                $product_id
            );

            $update->execute();
            $update->close();

            // DELETE OLD IMAGE AFTER SUCCESSFUL UPDATE
            if (
                $newImagePath !== null &&
                !empty($product['image'])
            ) {

                $oldImage = basename($product['image']);

                $oldImagePath = __DIR__ . "/uploads/" . $oldImage;

                if (
                    is_file($oldImagePath) &&
                    realpath($oldImagePath) !== realpath($newImagePath)
                ) {

                    if (!unlink($oldImagePath)) {
                        error_log(
                            "Unable to delete old product image: " .
                            $oldImagePath
                        );
                    }
                }
            }

            $success = "Product updated successfully!";

            // UPDATE CURRENT PRODUCT DATA
            $product['product_name'] = $product_name;
            $product['category_id'] = $category_id;
            $product['price'] = $price;
            $product['stock'] = $stock;
            $product['description'] = $description;
            $product['image'] = $image;

            // UPDATE IMAGE VARIABLE
            $image = $product['image'];

            // REGENERATE CSRF TOKEN
            $_SESSION['edit_product_token'] = bin2hex(random_bytes(32));

        } catch (Throwable $e) {

            error_log("Product update error: " . $e->getMessage());

            $errors[] = "Unable to update product.";

            // REMOVE NEW IMAGE IF DATABASE UPDATE FAILS
            if (
                $newImagePath !== null &&
                is_file($newImagePath)
            ) {
                if (!unlink($newImagePath)) {
                    error_log(
                        "Unable to remove failed product upload: " .
                        $newImagePath
                    );
                }
            }

            // RESTORE ORIGINAL IMAGE
            $image = $product['image'];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Product | FashionHub Admin</title>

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

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #333;
    text-decoration: none;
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

.success {
    background: #e3ffe8;
    color: #167532;
}

.preview {
    width: 150px;
    height: 150px;
    object-fit: cover;
    border-radius: 5px;
    margin-top: 10px;
    border: 1px solid #ddd;
}

small {
    display: block;
    margin-top: 8px;
    color: #666;
}

</style>

</head>

<body>

<div class="container">

<a href="admin_products.php" class="back">
    ← Back to Products
</a>

<h1>Edit Product</h1>

<?php if ($success): ?>

    <div class="message success">
        <?= e($success) ?>
    </div>

<?php endif; ?>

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
        name="edit_product_token"
        value="<?= e($_SESSION['edit_product_token']) ?>"
    >

    <div class="form-group">

        <label for="product_name">Product Name</label>

        <input
            type="text"
            id="product_name"
            name="product_name"
            maxlength="200"
            value="<?= e($product_name) ?>"
            required
        >

    </div>

    <div class="form-group">

        <label for="category_id">Category</label>

        <select
            id="category_id"
            name="category_id"
            required
        >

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

    <div class="form-group">

        <label for="price">Price (AED)</label>

        <input
            type="number"
            id="price"
            name="price"
            min="0"
            max="99999999.99"
            step="0.01"
            value="<?= e($price) ?>"
            required
        >

    </div>

    <div class="form-group">

        <label for="stock">Stock Quantity</label>

        <input
            type="number"
            id="stock"
            name="stock"
            min="0"
            step="1"
            value="<?= e($stock) ?>"
            required
        >

    </div>

    <div class="form-group">

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
            maxlength="10000"
        ><?= e($description) ?></textarea>

    </div>

    <div class="form-group">

        <label>Current Product Image</label>

        <?php if (!empty($image)): ?>

            <img
                src="uploads/<?= rawurlencode(basename($image)) ?>"
                alt="Product Image"
                class="preview"
            >

        <?php else: ?>

            <p>No image available.</p>

        <?php endif; ?>

    </div>

    <div class="form-group">

        <label for="image">Upload New Image (Optional)</label>

        <input
            type="file"
            id="image"
            name="image"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        >

        <small>
            Maximum size: 5 MB. Allowed formats: JPG, PNG and WEBP.
        </small>

    </div>

    <button type="submit">
        Update Product
    </button>

</form>

</div>

</body>
</html>

<?php
$categories->free();
$conn->close();
?>
```