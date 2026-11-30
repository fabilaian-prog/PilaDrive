<?php
$servername = "localhost";
$db_username = "root"; 
$db_password = "";     
$database = "sia102"; 

// This line forces MySQL to show exact errors
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($servername, $db_username, $db_password, $database);
} catch(Exception $e) {
    die("<div style='background: #ffcccc; color: red; padding: 20px; font-weight: bold;'>
            DATABASE CONNECTION FAILED: " . $e->getMessage() . "
         </div>");
}
?>