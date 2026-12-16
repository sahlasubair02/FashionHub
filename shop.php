```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// CREATE WISHLIST CSRF TOKEN
if (empty($_SESSION['wishlist_token'])) {
    $_SESSION['wishlist_token'] = bin2hex(random_bytes(32));
}

// CHECK CUSTOMER LOGIN
$isLoggedIn = isset($_SESSION['user_id']);
$user_id = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;

// FETCH PRODUCTS AND WISHLIST STATUS
if ($isLoggedIn) {

    $stmt = $conn->prepare("
        SELECT
            products.*,
            categories.category_name,
            CASE
                WHEN wishlist.product_id IS NOT NULL THEN 1
                ELSE 0
            END AS is_wishlisted
        FROM products
        INNER JOIN categories
            ON products.category_id = categories.id
        LEFT JOIN wishlist
            ON products.id = wishlist.product_id
            AND wishlist.user_id = ?
        ORDER BY products.id DESC
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $sql = "
        SELECT
            products.*,
            categories.category_name,
            0 AS is_wishlisted
        FROM products
        INNER JOIN categories
            ON products.category_id = categories.id
        ORDER BY products.id DESC
    ";

    $result = $conn->query($sql);

}

// CHECK QUERY RESULT
if (!$result) {
    http_response_code(500);
    exit("Unable to fetch products.");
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

    <title>Shop | FashionHub</title>

    <link rel="stylesheet" href="style.css">

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>

        .shop-search,
        .shop-controls select {
            padding: 13px 18px;
            border: 1px solid #ddd;
            outline: none;
            font-family: 'Poppins', sans-serif;
        }

        .shop-search {
            width: 250px;
        }

        .shop-controls select {
            background: white;
            cursor: pointer;
        }

        .shop-search:focus,
        .shop-controls select:focus {
            border-color: #a58b67;
        }

        .shop-controls {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .no-products {
            text-align: center;
            padding: 40px;
            width: 100%;
            color: #777;
        }

        .shop-product-card[hidden] {
            display: none;
        }

        /* WISHLIST BUTTON */

        .shop-wishlist-form {
            margin-top: 12px;
        }

        .shop-wishlist-btn {
            width: 100%;
            padding: 12px;
            background: white;
            color: #171717;
            border: 1px solid #171717;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 11px;
            letter-spacing: 1px;
            transition: 0.3s;
        }

        .shop-wishlist-btn:hover {
            background: #171717;
            color: white;
        }

        .shop-wishlist-btn.added {
            background: #f5f1eb;
            color: #806746;
            border-color: #a58b67;
            cursor: default;
        }

        .shop-wishlist-btn:disabled {
            cursor: not-allowed;
        }

        .shop-wishlist-login {
            display: block;
            text-align: center;
            margin-top: 12px;
            padding: 12px;
            background: white;
            border: 1px solid #171717;
            color: #171717;
            text-decoration: none;
            font-size: 11px;
            letter-spacing: 1px;
        }

        .shop-wishlist-login:hover {
            background: #171717;
            color: white;
        }

        @media(max-width: 600px) {

            .shop-controls {
                width: 100%;
            }

            .shop-search,
            .shop-controls select {
                width: 100%;
            }

        }

    </style>

</head>

<body>

    <!-- ANNOUNCEMENT BAR -->

    <div class="announcement">
        FREE SHIPPING ON ORDERS ABOVE $100
    </div>

    <!-- NAVIGATION -->

    <header>

        <nav class="navbar">

            <div class="logo">
                FASHION<span>HUB.</span>
            </div>

            <ul class="nav-links">

                <li><a href="index.php">Home</a></li>

                <li><a href="shop.php" class="active">Shop</a></li>

                <li><a href="wishlist.php">Wishlist</a></li>

                <li><a href="cart.php">Cart</a></li>

                <li><a href="account.php">My Account</a></li>

            </ul>

        </nav>

    </header>

    <!-- SHOP BANNER -->

    <section class="shop-banner">

        <p>FASHIONHUB COLLECTION</p>

        <h1>Discover Your Style</h1>

        <span>Explore timeless fashion for every occasion.</span>

    </section>

    <!-- SHOP SECTION -->

    <section class="shop-section">

        <div class="shop-heading">

            <div>

                <p>OUR COLLECTION</p>

                <h2>All Products</h2>

            </div>

            <!-- SEARCH AND SORT -->

            <div class="shop-controls">

                <input
                    type="search"
                    id="searchInput"
                    class="shop-search"
                    placeholder="Search products..."
                    aria-label="Search products"
                >

                <select id="sortProducts" aria-label="Sort products">

                    <option value="default">Newest First</option>

                    <option value="price-low">Price: Low to High</option>

                    <option value="price-high">Price: High to Low</option>

                    <option value="name-az">Name: A to Z</option>

                    <option value="name-za">Name: Z to A</option>

                </select>

            </div>

        </div>

        <!-- CATEGORY FILTERS -->

        <div class="filter-buttons">

            <button
                type="button"
                class="filter-btn active"
                data-category="all"
                aria-pressed="true"
            >
                All
            </button>

            <button
                type="button"
                class="filter-btn"
                data-category="Women"
                aria-pressed="false"
            >
                Women
            </button>

            <button
                type="button"
                class="filter-btn"
                data-category="Men"
                aria-pressed="false"
            >
                Men
            </button>

            <button
                type="button"
                class="filter-btn"
                data-category="Accessories"
                aria-pressed="false"
            >
                Accessories
            </button>

        </div>

        <!-- PRODUCTS -->

        <div class="shop-products" id="productContainer">

            <?php if ($result->num_rows > 0): ?>

                <?php while ($product = $result->fetch_assoc()): ?>

                    <div
                        class="shop-product-card"
                        data-category="<?php echo e($product['category_name']); ?>"
                        data-name="<?php echo e($product['product_name']); ?>"
                        data-price="<?php echo e($product['price']); ?>"
                        data-id="<?php echo (int)$product['id']; ?>"
                    >

                        <!-- PRODUCT IMAGE -->

                        <a href="product.php?id=<?php echo (int)$product['id']; ?>">

                            <img
                                src="<?php echo e($product['image']); ?>"
                                alt="<?php echo e($product['product_name']); ?>"
                                loading="lazy"
                            >

                        </a>

                        <!-- PRODUCT DETAILS -->

                        <div class="product-info">

                            <p>
                                <?php echo e($product['category_name']); ?>
                            </p>

                            <h3>
                                <?php echo e($product['product_name']); ?>
                            </h3>

                            <span>
                                $<?php echo number_format((float)$product['price'], 2); ?>
                            </span>

                            <a
                                href="product.php?id=<?php echo (int)$product['id']; ?>"
                                class="view-product-btn"
                            >
                                VIEW PRODUCT
                            </a>

                            <!-- WISHLIST -->

                            <?php if (!$isLoggedIn): ?>

                                <a
                                    href="login.php"
                                    class="shop-wishlist-login"
                                >
                                    ♡ LOGIN TO ADD TO WISHLIST
                                </a>

                            <?php elseif ((int)$product['is_wishlisted'] === 1): ?>

                                <button
                                    type="button"
                                    class="shop-wishlist-btn added"
                                    disabled
                                >
                                    ♥ ALREADY IN WISHLIST
                                </button>

                            <?php else: ?>

                                <form
                                    action="add_to_wishlist.php"
                                    method="POST"
                                    class="shop-wishlist-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo e($_SESSION['wishlist_token']); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php echo (int)$product['id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="shop-wishlist-btn"
                                    >
                                        ♡ ADD TO WISHLIST
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="no-products">
                    No products available.
                </p>

            <?php endif; ?>

            <!-- SEARCH/FILTER EMPTY MESSAGE -->

            <p
                class="no-products"
                id="noProducts"
                hidden
            >
                No products match your search.
            </p>

        </div>

    </section>

    <!-- FOOTER -->

    <footer class="footer">

        <p>
            &copy; <?php echo date('Y'); ?> FashionHub. All rights reserved.
        </p>

    </footer>

    <!-- JAVASCRIPT -->

    <script src="shop.js?v=11"></script>

</body>

</html>

<?php

// CLOSE DATABASE RESOURCES

if (isset($stmt)) {
    $stmt->close();
}

$conn->close();

?>
```