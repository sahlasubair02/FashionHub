```php
<?php

// LOAD SECURE SESSION CONFIGURATION
require_once __DIR__ . "/config/session.php";

// CUSTOMER LOGIN STATUS
$isLoggedIn = isset($_SESSION['user_id']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FashionHub | Luxury Fashion</title>

    <meta name="description" content="Discover timeless fashion, elegant clothing and accessories at FashionHub. Explore our latest collections.">

    <link rel="stylesheet" href="style.css">

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

</head>

<body>

    <!-- ANNOUNCEMENT BAR -->

    <div class="announcement">
        FREE SHIPPING ON ORDERS ABOVE $100
    </div>


    <!-- NAVIGATION BAR -->

    <header>

        <nav class="navbar">

            <a href="index.php" class="logo">
                FASHION<span>HUB.</span>
            </a>

            <ul class="nav-links">

                <li>
                    <a href="index.php" class="active">Home</a>
                </li>

                <li>
                    <a href="shop.php">Collections</a>
                </li>

                <li>
                    <a href="shop.php">New Arrivals</a>
                </li>

                <li>
                    <a href="#about">About</a>
                </li>

                <li>
                    <a href="#contact">Contact</a>
                </li>

                <li>
                    <a href="wishlist.php">Wishlist</a>
                </li>

            </ul>


            <div class="nav-icons">

                <a href="shop.php" aria-label="Search">
                    ⌕
                </a>

                <?php if ($isLoggedIn): ?>

                    <a href="account.php" aria-label="My Account">
                        ♙
                    </a>

                <?php else: ?>

                    <a href="login.php" aria-label="Login">
                        ♙
                    </a>

                <?php endif; ?>

                <a href="cart.php" aria-label="Shopping Bag">
                    🛍
                </a>

            </div>

        </nav>

    </header>


    <!-- HERO SECTION -->

    <section class="hero">

        <div class="hero-content">

            <p class="subtitle">
                THE NEW COLLECTION 2026
            </p>

            <h1>
                Elegance Is<br>
                An Attitude.
            </h1>

            <p class="hero-description">
                Discover timeless fashion, effortless beauty
                and styles designed to make you stand out.
            </p>

            <a href="shop.php" class="hero-btn">
                EXPLORE COLLECTION
            </a>

        </div>

    </section>


    <!-- CATEGORIES SECTION -->

    <section class="categories" id="collections">

        <div class="section-heading">

            <p>DISCOVER YOUR STYLE</p>

            <h2>Shop By Category</h2>

        </div>


        <div class="category-container">

            <div class="category-card women">

                <h3>Women</h3>

                <a href="shop.php?category=Women">
                    Explore Now →
                </a>

            </div>


            <div class="category-card men">

                <h3>Men</h3>

                <a href="shop.php?category=Men">
                    Explore Now →
                </a>

            </div>


            <div class="category-card accessories">

                <h3>Accessories</h3>

                <a href="shop.php?category=Accessories">
                    Explore Now →
                </a>

            </div>

        </div>

    </section>


    <!-- NEW ARRIVALS SECTION -->

    <section class="new-arrivals" id="new-arrivals">

        <div class="section-heading">

            <p>HANDPICKED FOR YOU</p>

            <h2>New Arrivals</h2>

        </div>


        <div class="product-container">

            <div class="product-card">

                <img
                    src="https://images.unsplash.com/photo-1539109136881-3be0616acf4b?w=600"
                    alt="Elegant women's outfit"
                    loading="lazy"
                >

                <h3>Elegant Summer Dress</h3>

                <p>$89.00</p>

                <a href="shop.php">
                    View Collection
                </a>

            </div>


            <div class="product-card">

                <img
                    src="https://images.unsplash.com/photo-1617137968427-85924c800a22?w=600"
                    alt="Men's formal outfit"
                    loading="lazy"
                >

                <h3>Classic Men's Suit</h3>

                <p>$149.00</p>

                <a href="shop.php">
                    View Collection
                </a>

            </div>


            <div class="product-card">

                <img
                    src="https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=600"
                    alt="Luxury handbag"
                    loading="lazy"
                >

                <h3>Luxury Handbag</h3>

                <p>$79.00</p>

                <a href="shop.php">
                    View Collection
                </a>

            </div>

        </div>

    </section>


    <!-- ABOUT SECTION -->

    <section class="about" id="about">

        <p>OUR PHILOSOPHY</p>

        <h2>
            Style That Speaks<br>
            Without Words.
        </h2>

        <p>
            At FashionHub, we believe fashion is more than clothing.
            It is an expression of personality, confidence and individuality.
        </p>

        <a href="shop.php" class="hero-btn">
            DISCOVER MORE
        </a>

    </section>


    <!-- FOOTER -->

    <footer id="contact">

        <h2>FASHIONHUB.</h2>

        <p>
            Luxury Fashion. Timeless Elegance.
        </p>

        <div class="footer-links">

            <a href="index.php">Home</a>

            <a href="shop.php">Shop</a>

            <a href="wishlist.php">Wishlist</a>

            <a href="cart.php">Cart</a>

            <a href="<?php echo $isLoggedIn ? 'account.php' : 'login.php'; ?>">
                My Account
            </a>

        </div>

        <p>
            &copy; <?php echo date('Y'); ?> FashionHub. All Rights Reserved.
        </p>

    </footer>


    <script src="script.js"></script>

</body>

</html>
```