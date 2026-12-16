<?php
// api/db_connect.php
$servidores_bd = ['db1', 'db2'];
$port = "3306";
$dbname = "studyspot_db";
$user = "root";
$pass = "root";

$pdo = null;
$ultimo_erro = "";

foreach ($servidores_bd as $host) {
    try {
        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 2
        ]);
        break; // Ligação bem-sucedida, sai do ciclo
    } catch (PDOException $e) {
        $ultimo_erro = $e->getMessage();
    }
}

if (!$pdo) {
    die("Erro crítico: Nenhuma base de dados disponível (" . $ultimo_erro . ")");
}
?>