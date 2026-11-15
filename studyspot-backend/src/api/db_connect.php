<?php
// api/db_connect.php
$host = "db_master";
$port = "3306"; 
$dbname = "studyspot_db";
$user = "root";
$pass = "root";

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch(PDOException $e) {
    die("Erro de ligação: " . $e->getMessage());
}
?>