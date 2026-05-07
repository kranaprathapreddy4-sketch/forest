<?php
// db.php - Database connection
$host = 'localhost';
$user = 'root';      // default XAMPP username
$pass = '';          // default XAMPP password (empty)
$dbname = 'deforestation_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

