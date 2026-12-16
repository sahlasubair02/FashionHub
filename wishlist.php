```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

require_once __DIR__ . "/config/database.php";

// CHECK CUSTOMER LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// CREATE WISHLIST CSRF TOKEN
if (empty($_SESSION['wishlist_token'])) {
    $_SESSION['wishlist_token'] = bin2hex(random_bytes(32));
}

// CUSTOMER ID
$user_id = (int)$_SESSION['user_id'];

// FETCH WISHLIST PRODUCTS
$stmt = $conn->prepare("
    SELECT
        w.id AS wishlist_id,
        p.id,
        p.product_name,
        p.price,
        p.image,
        p.stock,
        c.category_name
    FROM wishlist w
    INNER JOIN products p
        ON w.product_id = p.id
    LEFT JOIN categories c
        ON p.category_id = c.id
    WHERE w.user_id = ?
    ORDER BY w.id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$wishlist = $stmt->get_result();

// HTML ESCAPING FUNCTION
function e($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Wishlist | FashionHub</title>

<link rel="stylesheet" href="style.css">

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>

.wishlist-section {
    padding: 60px 8%;
    min-height: 70vh;
    background: #faf8f5;
}

.wishlist-heading {
    text-align: center;
    margin-bottom: 40px;
}

.wishlist-heading p {
    color: #888;
    font-size: 12px;
    letter-spacing: 2px;
}

.wishlist-heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 40px;
    margin: 15px 0;
}

.message {
    padding: 15px 20px;
    margin-bottom: 25px;
    background: #e4f5e8;
    color: #327344;
    border-radius: 5px;
    text-align: center;
}

.wishlist-grid {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(220px, 1fr)
    );
    gap: 25px;
}

.product-card {
    background: white;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: 0.3s;
}

.product-card:hover {
    transform: translateY(-5px);
}

.product-image {
    width: 100%;
    height: 260px;
    object-fit: cover;
    display: block;
    background: #f0ece6;
}

.product-info {
    padding: 20px;
}

.product-info h3 {
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    margin-bottom: 10px;
}

.category {
    font-size: 13px;
    color: #888;
}

.price {
    color: #a58b67;
    font-size: 19px;
    font-weight: 600;
    margin: 12px 0;
}

.stock {
    font-size: 13px;
    margin-bottom: 18px;
}

.in-stock {
    color: #327344;
}

.out-stock {
    color: #c0392b;
}

.buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 10px 14px;
    border: none;
    border-radius: 4px;
    text-decoration: none;
    cursor: pointer;
    font-family: inherit;
    font-size: 12px;
    text-align: center;
}

.view-btn {
    background: #171717;
    color: white;
}

.view-btn:hover {
    background: #a58b67;
}

.remove-btn {
    background: #f5e5e3;
    color: #b52d2d;
}

.remove-btn:hover {
    background: #d93025;
    color: white;
}

.empty {
    background: white;
    padding: 60px 20px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.empty h2 {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    margin-bottom: 12px;
}

.empty p {
    color: #777;
    line-height: 1.7;
}

.empty a {
    display: inline-block;
    margin-top: 22px;
    background: #171717;
    color: white;
    padding: 14px 25px;
    text-decoration: none;
    letter-spacing: 1px;
}

.empty a:hover {
    background: #a58b67;
}

@media (max-width: 600px) {

    .wishlist-section {
        padding: 40px 5%;
    }

    .wishlist-heading h1 {
        font-size: 32px;
    }

    .product-image {
        height: 230px;
    }

    .buttons {
        flex-direction: column;
    }

    .buttons form {
        width: 100%;
    }

    .buttons .btn {
        width: 100%;
    }

}

</style>

</head>

<body>

<div class="announcement">
    FREE SHIPPING ON ORDERS ABOVE AED 100
</div>

<header>

<nav class="navbar">

    <div class="logo">
        FASHION<span>HUB.</span>
    </div>

    <ul class="nav-links">

        <li><a href="index.php">Home</a></li>

        <li><a href="shop.php">Shop</a></li>

        <li><a href="wishlist.php">Wishlist</a></li>

        <li><a href="cart.php">Cart</a></li>

        <li><a href="my_orders.php">My Orders</a></li>

        <li><a href="account.php">My Account</a></li>

    </ul>

</nav>

</header>

<section class="wishlist-section">

    <div class="wishlist-heading">

        <p>YOUR FASHIONHUB ACCOUNT</p>

        <h1>My Wishlist ❤️</h1>

        <p>Your favourite fashion pieces, all in one place.</p>

    </div>

    <?php if (isset($_GET['added'])): ?>

        <div class="message">
            Product added to your wishlist successfully.
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['removed'])): ?>

        <div class="message">
            Product removed from your wishlist.
        </div>

    <?php endif; ?>

    <?php if ($wishlist->num_rows > 0): ?>

        <div class="wishlist-grid">

            <?php while ($product = $wishlist->fetch_assoc()): ?>

                <?php

                $inStock = (int)$product['stock'] > 0;

                $image = trim((string)($product['image'] ?? ''));

                ?>

                <div class="product-card">

                    <a href="product.php?id=<?php echo (int)$product['id']; ?>">

                        <img
                            class="product-image"
                            src="<?php echo e($image !== '' ? $image : 'assets/images/no-image.png'); ?>"
                            alt="<?php echo e($product['product_name']); ?>"
                            onerror="this.onerror=null;this.src='assets/images/no-image.png';"
                        >

                    </a>

                    <div class="product-info">

                        <h3>
                            <?php echo e($product['product_name']); ?>
                        </h3>

                        <p class="category">

                            Category:

                            <?php
                            echo e(
                                $product['category_name'] ??
                                'Uncategorized'
                            );
                            ?>

                        </p>

                        <p class="price">

                            AED <?php

                            echo number_format(
                                (float)$product['price'],
                                2
                            );

                            ?>

                        </p>

                        <p class="stock <?php
                            echo $inStock ? 'in-stock' : 'out-stock';
                        ?>">

                            <?php if ($inStock): ?>

                                ✓ In Stock

                            <?php else: ?>

                                ✕ Out of Stock

                            <?php endif; ?>

                        </p>

                        <div class="buttons">

                            <a
                                class="btn view-btn"
                                href="product.php?id=<?php echo (int)$product['id']; ?>"
                            >
                                VIEW PRODUCT
                            </a>

                            <form
                                action="remove_from_wishlist.php"
                                method="POST"
                                onsubmit="return confirm('Remove this product from your wishlist?');"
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
                                    class="btn remove-btn"
                                >
                                    REMOVE
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <h2>Your wishlist is empty ❤️</h2>

            <p>
                You haven't added any products to your wishlist yet.
            </p>

            <a href="shop.php">
                EXPLORE PRODUCTS
            </a>

        </div>

    <?php endif; ?>

</section>

<footer>

    <h2>FASHIONHUB.</h2>

    <p>Luxury Fashion. Timeless Elegance.</p>

    <p>
        © <?php echo date('Y'); ?>
        FashionHub. All Rights Reserved.
    </p>

</footer>

</body>

</html>

<?php

$stmt->close();

$conn->close();

?>
```
