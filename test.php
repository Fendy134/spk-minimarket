<?php
session_start();
echo "<h1>Session Data:</h1>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['role'])) {
    echo "<h2>Role: " . $_SESSION['role'] . "</h2>";
} else {
    echo "<h2 style='color:red;'>ROLE TIDAK DITEMUKAN!</h2>";
}
?>
