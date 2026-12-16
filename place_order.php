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

// ONLY ALLOW POST REQUESTS
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

// VERIFY CSRF TOKEN
if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !isset($_SESSION['checkout_token']) ||
    !is_string($_SESSION['checkout_token']) ||
    !hash_equals($_SESSION['checkout_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    die("Invalid security token. Please refresh checkout and try again.");
}

// CHECK CART
if (
    !isset($_SESSION['cart']) ||
    !is_array($_SESSION['cart']) ||
    empty($_SESSION['cart'])
) {
    header("Location: shop.php");
    exit();
}

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// SAFELY READ POST VALUES
function getPostValue($key) {

    if (
        !isset($_POST[$key]) ||
        !is_string($_POST[$key])
    ) {
        return '';
    }

    return trim($_POST[$key]);
}

// CUSTOMER INFORMATION
$user_id = filter_var(
    $_SESSION['user_id'],
    FILTER_VALIDATE_INT
);

if (!$user_id || $user_id < 1) {
    header("Location: login.php");
    exit();
}

$customer_name = getPostValue('customer_name');
$email = getPostValue('email');
$phone = getPostValue('phone');
$address = getPostValue('address');
$city = getPostValue('city');
$postal_code = getPostValue('postal_code');
$payment_method = getPostValue('payment_method');

// VALIDATE CUSTOMER INFORMATION
if (
    $customer_name === '' ||
    strlen($customer_name) > 150 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    $phone === '' ||
    strlen($phone) > 30 ||
    $address === '' ||
    strlen($address) > 2000 ||
    $city === '' ||
    strlen($city) > 100 ||
    $postal_code === '' ||
    strlen($postal_code) > 20
) {
    http_response_code(400);
    die("Invalid customer information. Please check your details.");
}

// VALIDATE PAYMENT METHOD
$allowedPayments = [
    'Cash on Delivery',
    'Card (Demo)'
];

if (!in_array($payment_method, $allowedPayments, true)) {
    http_response_code(400);
    die("Invalid payment method.");
}

// TRANSACTION STATUS
$transactionStarted = false;

try {

    // VALIDATE CART ITEMS
    $validatedCart = [];

    $requiredStock = [];

    foreach ($_SESSION['cart'] as $item) {

        if (!is_array($item)) {
            throw new Exception("Invalid shopping cart information.");
        }

        $product_id = filter_var(
            $item['product_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $item['quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        $size = $item['size'] ?? '';

        $color = $item['color'] ?? '';

        // VALIDATE PRODUCT DETAILS
        if (
            !$product_id ||
            $product_id < 1 ||
            $quantity === false ||
            $quantity === null ||
            $quantity < 1 ||
            $quantity > 10 ||
            !is_string($size) ||
            !is_string($color) ||
            !in_array($size, ['S', 'M', 'L', 'XL'], true) ||
            !in_array($color, ['Black', 'Beige', 'White'], true)
        ) {
            throw new Exception("Invalid product information in your cart.");
        }

        // SAVE VALIDATED ITEM
        $validatedCart[] = [

            'product_id' => $product_id,

            'quantity' => $quantity,

            'size' => $size,

            'color' => $color

        ];

        // AGGREGATE REQUIRED STOCK BY PRODUCT
        if (!isset($requiredStock[$product_id])) {
            $requiredStock[$product_id] = 0;
        }

        $requiredStock[$product_id] += $quantity;

        // MAXIMUM CART QUANTITY PER PRODUCT
        if ($requiredStock[$product_id] > 10) {
            throw new Exception(
                "Maximum quantity allowed is 10 per product."
            );
        }

    }

    if (empty($validatedCart)) {
        throw new Exception("Your shopping cart is empty.");
    }

    // SORT PRODUCT IDS TO KEEP LOCK ORDER CONSISTENT
    ksort($requiredStock);

    // START DATABASE TRANSACTION
    $conn->begin_transaction();

    $transactionStarted = true;

    // STORE LOCKED PRODUCTS
    $products = [];

    // PREPARE PRODUCT LOCK QUERY
    $productStmt = $conn->prepare("
        SELECT
            id,
            product_name,
            price,
            stock
        FROM products
        WHERE id = ?
        FOR UPDATE
    ");

    // LOCK AND VERIFY PRODUCTS
    foreach ($requiredStock as $product_id => $requiredQuantity) {

        $product_id = (int)$product_id;

        $productStmt->bind_param("i", $product_id);

        $productStmt->execute();

        $product = $productStmt->get_result()->fetch_assoc();

        if (!$product) {
            throw new Exception(
                "A product in your cart no longer exists."
            );
        }

        $availableStock = (int)$product['stock'];

        if ($availableStock < $requiredQuantity) {

            throw new Exception(
                "Insufficient stock for " .
                $product['product_name'] .
                ". Available stock: " .
                $availableStock
            );

        }

        $products[$product_id] = $product;

    }

    $productStmt->close();

    // CALCULATE ORDER TOTAL
    $orderItems = [];

    $total = 0;

    foreach ($validatedCart as $item) {

        $product_id = $item['product_id'];

        $product = $products[$product_id];

        $price = (float)$product['price'];

        $quantity = $item['quantity'];

        $subtotal = $price * $quantity;

        $total += $subtotal;

        $orderItems[] = [

            'product_id' => $product_id,

            'product_name' => $product['product_name'],

            'price' => $price,

            'quantity' => $quantity,

            'size' => $item['size'],

            'color' => $item['color']

        ];

    }

    if (!is_finite($total) || $total <= 0) {
        throw new Exception("Invalid order total.");
    }

    // INSERT ORDER
    $orderStmt = $conn->prepare("
        INSERT INTO orders
        (
            user_id,
            customer_name,
            email,
            phone,
            address,
            city,
            postal_code,
            payment_method,
            total_amount,
            order_status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");

    $orderStmt->bind_param(
        "isssssssd",
        $user_id,
        $customer_name,
        $email,
        $phone,
        $address,
        $city,
        $postal_code,
        $payment_method,
        $total
    );

    $orderStmt->execute();

    $order_id = (int)$conn->insert_id;

    $orderStmt->close();

    if ($order_id < 1) {
        throw new Exception("Unable to generate order number.");
    }

    // PREPARE ORDER ITEMS QUERY
    $itemStmt = $conn->prepare("
        INSERT INTO order_items
        (
            order_id,
            product_id,
            product_name,
            price,
            quantity,
            size,
            color
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    // INSERT ORDER ITEMS
    foreach ($orderItems as $item) {

        $product_id = $item['product_id'];

        $product_name = $item['product_name'];

        $price = $item['price'];

        $quantity = $item['quantity'];

        $size = $item['size'];

        $color = $item['color'];

        $itemStmt->bind_param(
            "iisdiss",
            $order_id,
            $product_id,
            $product_name,
            $price,
            $quantity,
            $size,
            $color
        );

        $itemStmt->execute();

    }

    $itemStmt->close();

    // PREPARE STOCK UPDATE QUERY
    $stockStmt = $conn->prepare("
        UPDATE products
        SET stock = stock - ?
        WHERE id = ?
        AND stock >= ?
    ");

    // REDUCE PRODUCT STOCK
    foreach ($requiredStock as $product_id => $quantity) {

        $product_id = (int)$product_id;

        $stockStmt->bind_param(
            "iii",
            $quantity,
            $product_id,
            $quantity
        );

        $stockStmt->execute();

        if ($stockStmt->affected_rows !== 1) {
            throw new Exception("Insufficient stock. Please try again.");
        }

    }

    $stockStmt->close();

    // COMMIT TRANSACTION
    $conn->commit();

    $transactionStarted = false;

    // CLEAR CART
    $_SESSION['cart'] = [];

    // SAVE LAST ORDER ID
    $_SESSION['last_order_id'] = $order_id;

    // INVALIDATE CHECKOUT TOKEN
    unset($_SESSION['checkout_token']);

    // REDIRECT TO ORDER CONFIRMATION
    header("Location: order_confirmation.php?id=" . $order_id);
    exit();

} catch (Throwable $e) {

    // ROLLBACK TRANSACTION
    if ($transactionStarted) {

        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log(
                "FashionHub Rollback Error: " .
                $rollbackError->getMessage()
            );
        }

    }

    // LOG ERROR
    error_log(
        "FashionHub Order Error: " .
        $e->getMessage()
    );

    // SAFE ERROR PAGE
    http_response_code(500);

    ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>

        <meta charset="UTF-8">

        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Order Error | FashionHub</title>

        <style>

            * {
                box-sizing: border-box;
            }

            body {
                font-family: Arial, sans-serif;
                background: #f5f5f5;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
            }

            .error-box {
                background: white;
                padding: 35px;
                border-radius: 12px;
                text-align: center;
                max-width: 420px;
                width: 100%;
                box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            }

            h2 {
                color: #c0392b;
            }

            p {
                color: #555;
                line-height: 1.6;
            }

            a {
                display: inline-block;
                margin-top: 15px;
                padding: 12px 22px;
                background: #222;
                color: white;
                text-decoration: none;
                border-radius: 6px;
            }

            a:hover {
                background: #a58b67;
            }

        </style>

    </head>

    <body>

        <div class="error-box">

            <h2>Unable to Place Order</h2>

            <p>
                Something went wrong while processing your order.
                Your cart has been preserved.
                Please try again.
            </p>

            <a href="cart.php">Return to Cart</a>

        </div>

    </body>

    </html>

    <?php

}

?>
```