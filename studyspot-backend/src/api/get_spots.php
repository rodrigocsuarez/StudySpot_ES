<?php
session_start();
header('Content-Type: application/json');
require 'db_connect.php';

// 1. Ir buscar as preferências do utilizador (se estiver logado)
$userPrefs = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT pref_ruido, pref_wifi, pref_tomadas, pref_lotacao FROM utilizadores WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userPrefs = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 2. Ir buscar os locais e a Média Real das reviews
$query = "
    SELECT 
        s.id, s.nome, s.tipo, s.lat, s.lng, s.descricao, s.imagem_url,
        COALESCE(AVG(r.nota_ruido), 0) as media_ruido,
        COALESCE(AVG(r.nota_wifi), 0) as media_wifi,
        COALESCE(AVG(r.nota_tomadas), 0) as media_tomadas,
        COALESCE(AVG(r.nota_lotacao), 0) as media_lotacao,
        COUNT(r.id) as total_reviews
    FROM spots s
    LEFT JOIN reviews r ON s.id = r.spot_id
    WHERE s.status = 1
    GROUP BY s.id
";
$spots = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

//  O Algoritmo 

if ($userPrefs) {
    foreach ($spots as &$spot) {
        if ($spot['total_reviews'] > 0) {
            $distancia_ruido = abs($userPrefs['pref_ruido'] - $spot['media_ruido']);
            $distancia_wifi = abs($userPrefs['pref_wifi'] - $spot['media_wifi']);
            $distancia_tomadas = abs($userPrefs['pref_tomadas'] - $spot['media_tomadas']);
            $distancia_lotacao = abs($userPrefs['pref_lotacao'] - $spot['media_lotacao']);
            
            $distancia_total = $distancia_ruido + $distancia_wifi + $distancia_tomadas + $distancia_lotacao;
            $match_percentagem = 100 - (($distancia_total / 16) * 100);
            
            $spot['match_score'] = round($match_percentagem);
        } else {
            // Locais sem reviews recebem -1 para ficarem no fim da lista
            $spot['match_score'] = -1; 
        }
    }
    unset($spot); // Quebrar a referência de memória

 
    usort($spots, function($a, $b) {
        return $b['match_score'] <=> $a['match_score'];
    });
}

echo json_encode($spots);