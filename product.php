```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// GENERATE CSRF TOKENS
if (empty($_SESSION['cart_token'])) {
    $_SESSION['cart_token'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['wishlist_token'])) {
    $_SESSION['wishlist_token'] = bin2hex(random_bytes(32));
}

// VALIDATE PRODUCT ID
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    http_response_code(400);
    exit("Invalid product ID.");
}

// FETCH PRODUCT
$stmt = $conn->prepare("
    SELECT
        products.*,
        categories.category_name
    FROM products
    LEFT JOIN categories
        ON products.category_id = categories.id
    WHERE products.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();

$stmt->close();

// CHECK PRODUCT EXISTS
if (!$product) {
    $conn->close();

    http_response_code(404);
    exit("Product not found.");
}

// PRODUCT DETAILS
$stock = max(0, (int)$product['stock']);
$maxQuantity = min(10, $stock);

$isLoggedIn = isset($_SESSION['user_id']);
$isWishlisted = false;

// CHECK WISHLIST STATUS
if ($isLoggedIn) {

    $user_id = (int)$_SESSION['user_id'];

    $wishlistStmt = $conn->prepare("
        SELECT id
        FROM wishlist
        WHERE user_id = ?
        AND product_id = ?
        LIMIT 1
    ");

    $wishlistStmt->bind_param("ii", $user_id, $product_id);
    $wishlistStmt->execute();

    $wishlistResult = $wishlistStmt->get_result();
    $isWishlisted = $wishlistResult->num_rows > 0;

    $wishlistStmt->close();
}

// STOCK STATUS
if ($stock <= 0) {
    $stockText = "Out of Stock";
    $stockClass = "out-stock";
} elseif ($stock <= 5) {
    $stockText = "Only " . $stock . " left!";
    $stockClass = "low-stock";
} else {
    $stockText = "In Stock";
    $stockClass = "in-stock";
}

// PRODUCT IMAGE
$productImage = !empty($product['image'])
    ? $product['image']
    : 'images/no-image.png';

// WISHLIST MESSAGE
$wishlistMessage = "";

if (isset($_GET['wishlist']) && is_string($_GET['wishlist'])) {

    if ($_GET['wishlist'] === 'added') {
        $wishlistMessage = "Product added to your wishlist!";
    } elseif ($_GET['wishlist'] === 'exists') {
        $wishlistMessage = "This product is already in your wishlist.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($product['product_name']) ?> | FashionHub</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="navbar">

    <div class="logo">
        <a href="index.php">FashionHub</a>
    </div>

    <nav>

        <a href="index.php">Home</a>

        <a href="shop.php">Shop</a>

        <a href="wishlist.php">Wishlist</a>

        <a href="cart.php">Cart</a>

        <?php if ($isLoggedIn): ?>

            <a href="account.php">My Account</a>

            <a href="logout.php">Logout</a>

        <?php else: ?>

            <a href="login.php">Login</a>

        <?php endif; ?>

    </nav>

</header>

<section class="product-details">

    <div class="product-image">

        <img
            src="<?= e($productImage) ?>"
            alt="<?= e($product['product_name']) ?>"
        >

    </div>

    <div class="product-info">

        <p class="product-category">
            <?= e($product['category_name'] ?? 'Uncategorized') ?>
        </p>

        <h1>
            <?= e($product['product_name']) ?>
        </h1>

        <h2 class="product-price">
            AED <?= number_format((float)$product['price'], 2) ?>
        </h2>

        <p class="product-description">
            <?= nl2br(e($product['description'] ?? '')) ?>
        </p>

        <p class="stock-status <?= e($stockClass) ?>">
            <?= e($stockText) ?>
        </p>

        <?php if ($wishlistMessage !== ""): ?>

            <p class="success-message">
                <?= e($wishlistMessage) ?>
            </p>

        <?php endif; ?>

        <!-- ADD TO CART -->

        <form
            action="add_to_cart.php"
            method="POST"
            id="cartForm"
        >

            <input
                type="hidden"
                name="product_id"
                value="<?= (int)$product['id'] ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['cart_token']) ?>"
            >

            <!-- SIZE -->

            <div class="size-selection">

                <h3>Select Size</h3>

                <div class="size-options">

                    <?php foreach (['S', 'M', 'L', 'XL'] as $size): ?>

                        <button
                            type="button"
                            class="size-btn"
                            data-size="<?= e($size) ?>"
                            aria-pressed="false"
                            <?= $stock <= 0 ? 'disabled' : '' ?>
                        >
                            <?= e($size) ?>
                        </button>

                    <?php endforeach; ?>

                </div>

                <input
                    type="hidden"
                    name="size"
                    id="selectedSize"
                    value=""
                >

            </div>

            <!-- COLOR -->

            <div class="color-selection">

                <h3>Select Color</h3>

                <select
                    name="color"
                    required
                    <?= $stock <= 0 ? 'disabled' : '' ?>
                >

                    <option value="Black">Black</option>
                    <option value="Beige">Beige</option>
                    <option value="White">White</option>

                </select>

            </div>

            <!-- QUANTITY -->

            <div class="quantity-selection">

                <h3>Quantity</h3>

                <div class="quantity-control">

                    <button
                        type="button"
                        id="decrease"
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                    >
                        -
                    </button>

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        value="<?= $stock > 0 ? 1 : 0 ?>"
                        min="<?= $stock > 0 ? 1 : 0 ?>"
                        max="<?= $maxQuantity ?>"
                        required
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                    >

                    <button
                        type="button"
                        id="increase"
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                    >
                        +
                    </button>

                </div>

            </div>

            <!-- ADD TO CART BUTTON -->

            <button
                type="submit"
                class="btn"
                <?= $stock <= 0 ? 'disabled' : '' ?>
            >
                <?= $stock > 0 ? 'Add to Cart' : 'Out of Stock' ?>
            </button>

        </form>

        <!-- WISHLIST -->

        <div class="wishlist-section">

            <?php if ($isLoggedIn): ?>

                <?php if ($isWishlisted): ?>

                    <button
                        type="button"
                        class="wishlist-btn"
                        disabled
                    >
                        ♥ Already in Wishlist
                    </button>

                <?php else: ?>

                    <form
                        action="add_to_wishlist.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)$product['id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION['wishlist_token']) ?>"
                        >

                        <button
                            type="submit"
                            class="wishlist-btn"
                        >
                            ♡ Add to Wishlist
                        </button>

                    </form>

                <?php endif; ?>

            <?php else: ?>

                <a href="login.php" class="wishlist-btn">
                    ♡ Login to Add to Wishlist
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>

<footer class="footer">

    <p>
        &copy; <?= date('Y') ?> FashionHub. All Rights Reserved.
    </p>

</footer>

<script src="script.js?v=3"></script>

</body>
</html>

<?php

$conn->close();

?>
```