<?php

echo "<h2>FashionHub File Check</h2>";

$path = __DIR__ . "/admin_login.php";

echo "Expected file path: " . $path . "<br><br>";

if (file_exists($path)) {
    echo "<h3 style='color:green'>admin_login.php EXISTS</h3>";
} else {
    echo "<h3 style='color:red'>admin_login.php NOT FOUND</h3>";
}

echo "<br>Files beginning with admin:<br>";

foreach (glob(__DIR__ . "/admin*") as $file) {
    echo htmlspecialchars(basename($file)) . "<br>";
}

?>