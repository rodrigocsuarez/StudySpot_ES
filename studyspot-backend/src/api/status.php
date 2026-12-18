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

function ping_no($host, $proprio_nome) {
    if ($host === $proprio_nome) {
        return [
            'online' => true,
            'latencia_ms' => 0.1,
            'boot_ts' => (int)(@filemtime('/proc/1') ?: 0)
        ];
    }
    $t0 = microtime(true);
    $ctx = stream_context_create(['http' => ['timeout' => 0.4, 'ignore_errors' => true]]);
    $res = @file_get_contents("http://$host/ping.php", false, $ctx);
    if ($res !== false && is_numeric(trim($res))) {
        return [
            'online' => true,
            'latencia_ms' => round((microtime(true) - $t0) * 1000, 1),
            'boot_ts' => (int)trim($res)
        ];
    }
    return ['online' => false, 'latencia_ms' => 0, 'boot_ts' => 0];
}

$db1 = testar_no_bd('db1');
$db2 = testar_no_bd('db2');
$bd_ligada_atualmente = $db1['online'] ? 'db1' : ($db2['online'] ? 'db2' : 'nenhuma');

$meus_ips = gethostbynamel(gethostname()) ?: [];
$backend_nome = gethostname();
if (in_array(gethostbyname('backend1'), $meus_ips, true)) {
    $backend_nome = 'backend1';
} elseif (in_array(gethostbyname('backend2'), $meus_ips, true)) {
    $backend_nome = 'backend2';
}

$tempo_failover_bd_ms = (!$db1['online'] && $db2['online'])
    ? round($db1['latencia_ms'] + $db2['latencia_ms'], 1)
    : ($db1['online'] ? $db1['latencia_ms'] : 0);

echo json_encode([
    'timestamp' => date('H:i:s'),
    'backend_respondeu' => $backend_nome,
    'bd_ligada' => $bd_ligada_atualmente,
    'tempo_total_ms' => round((microtime(true) - $inicio_total) * 1000, 1),
    'tempo_failover_bd_ms' => $tempo_failover_bd_ms,
    'nos' => [
        'frontend1' => ping_no('frontend1', $backend_nome),
        'frontend2' => ping_no('frontend2', $backend_nome),
        'backend1' => ping_no('backend1', $backend_nome),
        'backend2' => ping_no('backend2', $backend_nome),
        'motor_ia' => ping_porta('127.0.0.1', 5000),
        'db1' => $db1,
        'db2' => $db2
    ]
]);
