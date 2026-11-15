<?php
session_start();
header('Content-Type: application/json');
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    exit(json_encode(['sucesso' => false, 'erro' => 'Não autorizado']));
}

$ruido = $_POST['pref_ruido'] ?? 3;
$wifi = $_POST['pref_wifi'] ?? 3;
$tomadas = $_POST['pref_tomadas'] ?? 3;
$lotacao = $_POST['pref_lotacao'] ?? 3;

$stmt = $pdo->prepare("UPDATE utilizadores SET pref_ruido = ?, pref_wifi = ?, pref_tomadas = ?, pref_lotacao = ? WHERE id = ?");
$sucesso = $stmt->execute([$ruido, $wifi, $tomadas, $lotacao, $_SESSION['user_id']]);

echo json_encode(['sucesso' => $sucesso]);