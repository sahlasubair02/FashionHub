```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

// CUSTOMER LOGIN CHECK
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// CUSTOMER NAME
$user_name = $_SESSION['user_name'] ?? 'Customer';

// HTML ESCAPING
$user_name = htmlspecialchars(
    (string)$user_name,
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Account | FashionHub</title>

<link rel="stylesheet" href="style.css">

</head>

<body>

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

            <li><a href="logout.php">Logout</a></li>

        </ul>

    </nav>

</header>

<section class="account-section">

    <p>WELCOME TO FASHIONHUB</p>

    <h1>
        Hello, <?php echo $user_name; ?>!
    </h1>

    <p>
        Welcome to your personal shopping account.
    </p>

    <div class="account-buttons">

        <a href="shop.php">
            CONTINUE SHOPPING
        </a>

        <a href="cart.php">
            VIEW MY CART
        </a>

        <a href="wishlist.php">
            MY WISHLIST
        </a>

        <a href="my_orders.php">
            VIEW MY ORDERS
        </a>

    </div>

</section>

<footer>

    <h2>FASHIONHUB.</h2>

    <p>Luxury Fashion. Timeless Elegance.</p>

    <p>© 2026 FashionHub. All Rights Reserved.</p>

</footer>

</body>

</html>
```
