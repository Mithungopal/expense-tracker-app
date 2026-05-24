<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<div style='color:red;padding:20px;border:1px solid red;background:#fff5f5;font-family:sans-serif;'>
            <h3>Database Engine Connection Crash!</h3>
            <p>" . mysqli_connect_error() . "</p>
         </div>");
}
?>