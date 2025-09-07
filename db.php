<?php
$servername = "127.0.0.1";
$username   = "hairuser"; 
$password   = "hair123";
$dbname     = "hair";
$port       = 3308;   // your MySQL port

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

?>
