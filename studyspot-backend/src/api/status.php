<?php
header('Content-Type: application/json; charset=utf-8');

$inicio_total = microtime(true);

function testar_no_bd($host) {
    $t0 = microtime(true);
    try {
        $pdo = new PDO(
            "mysql:host=$host;port=3306;dbname=studyspot_db;charset=utf8mb4",
            "root",
            "root",
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 1
            ]
        );
        $latencia_ms = round((microtime(true) - $t0) * 1000, 1);

        $rep = false;
        try {
            $stmt = $pdo->query("SHOW REPLICA STATUS");
            $rep = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}

        $replicacao_ok = false;
        if ($rep) {
            $io = $rep['Replica_IO_Running'] ?? $rep['Slave_IO_Running'] ?? 'No';
            $sql = $rep['Replica_SQL_Running'] ?? $rep['Slave_SQL_Running'] ?? 'No';
            $replicacao_ok = ($io === 'Yes' && $sql === 'Yes');
        }

        $spots = $pdo->query("SELECT COUNT(*) FROM spots")->fetchColumn();

        return [
            'online' => true,
            'latencia_ms' => $latencia_ms,
            'replicacao_ativa' => $replicacao_ok,
            'total_spots' => (int)$spots
        ];
    } catch (Exception $e) {
        return [
            'online' => false,
            'latencia_ms' => round((microtime(true) - $t0) * 1000, 1),
            'replicacao_ativa' => false,
            'total_spots' => 0
        ];
    }
}

function ping_porta($host, $porta) {
    $t0 = microtime(true);
    $fp = @fsockopen($host, $porta, $errno, $errstr, 0.5);
    if ($fp) {
        fclose($fp);
        return ['online' => true, 'latencia_ms' => round((microtime(true) - $t0) * 1000, 1)];
    }
    return ['online' => false, 'latencia_ms' => 0];
}

$db1 = testar_no_bd('db1');
$db2 = testar_no_bd('db2');
$bd_ligada_atualmente = $db1['online'] ? 'db1' : ($db2['online'] ? 'db2' : 'nenhuma');

echo json_encode([
    'timestamp' => date('H:i:s'),
    'backend_respondeu' => gethostname(),
    'bd_ligada' => $bd_ligada_atualmente,
    'tempo_total_ms' => round((microtime(true) - $inicio_total) * 1000, 1),
    'nos' => [
        'backend1' => ping_porta('backend1', 80),
        'backend2' => ping_porta('backend2', 80),
        'motor_ia' => ping_porta('127.0.0.1', 5000),
        'db1' => $db1,
        'db2' => $db2
    ]
]);
