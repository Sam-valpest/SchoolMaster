<?php
$servername = "schoolmaster.top";
$username = "schoolma_rootsm";
$password = "S)m1%MsAquUK~wMa";
$dbname = "schoolma_database";

try {
  $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
  // set the PDO error mode to exception
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  //echo "Connected successfully";
} catch(PDOException $e) {
  // echo "Connection failed: " . $e->getMessage();
}
?>