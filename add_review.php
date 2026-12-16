<?php

session_start();

require_once "config/database.php";

// Check customer login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: shop.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);

$review_text = trim($_POST['review_text'] ?? '');

if (
    !$product_id ||
    $product_id < 1 ||
    !$rating ||
    $rating < 1 ||
    $rating > 5 ||
    $review_text === '' ||
    strlen($review_text) > 2000
) {
    die("Invalid review details. Please go back and try again.");
}

// Check whether product exists
$productStmt = $conn->prepare("
    SELECT id
    FROM products
    WHERE id = ?
");

$productStmt->bind_param("i", $product_id);
$productStmt->execute();

$product = $productStmt->get_result()->fetch_assoc();
$productStmt->close();

if (!$product) {
    die("Product not found.");
}

// Check whether customer already reviewed this product
$checkStmt = $conn->prepare("
    SELECT id
    FROM reviews
    WHERE user_id = ? AND product_id = ?
");

$checkStmt->bind_param("ii", $user_id, $product_id);
$checkStmt->execute();

$existingReview = $checkStmt->get_result()->fetch_assoc();
$checkStmt->close();

if ($existingReview) {
    header("Location: product.php?id=" . $product_id . "&review=exists");
    exit();
}

// Insert review
$insertStmt = $conn->prepare("
    INSERT INTO reviews (user_id, product_id, rating, review_text)
    VALUES (?, ?, ?, ?)
");

$insertStmt->bind_param(
    "iiis",
    $user_id,
    $product_id,
    $rating,
    $review_text
);

if ($insertStmt->execute()) {

    $insertStmt->close();

    header("Location: product.php?id=" . $product_id . "&review=success");
    exit();

} else {

    $insertStmt->close();

    header("Location: product.php?id=" . $product_id . "&review=error");
    exit();

}

?>