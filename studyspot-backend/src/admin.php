<?php
session_start();
// Proteção de rota
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: index.php"); exit;
}
require 'api/db_connect.php';

// 1. EXTRAÇÃO DE DADOS REAIS (ESTATÍSTICA DESCRITIVA)

// KPIs Globais
$count_users = $pdo->query("SELECT COUNT(*) FROM utilizadores")->fetchColumn();
$count_spots = $pdo->query("SELECT COUNT(*) FROM spots WHERE status = 1")->fetchColumn();
$count_pending = $pdo->query("SELECT COUNT(*) FROM spots WHERE status = 0")->fetchColumn();
$count_reviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

// Distribuição Categórica (Normaliza acentos/maiúsculas e inclui qualquer categoria existente)
$raw_tipos = $pdo->query("SELECT tipo, COUNT(*) as total FROM spots WHERE status = 1 GROUP BY tipo")->fetchAll(PDO::FETCH_ASSOC);
$contagem_categorias = [
    'Cafés' => 0,
    'Bibliotecas' => 0,
    'Coworks' => 0
];

foreach ($raw_tipos as $row) {
    $tipo_norm = mb_strtolower(trim($row['tipo']), 'UTF-8');
    $total = (int)$row['total'];
    if (str_contains($tipo_norm, 'caf')) {
        $contagem_categorias['Cafés'] += $total;
    } elseif (str_contains($tipo_norm, 'biblio')) {
        $contagem_categorias['Bibliotecas'] += $total;
    } elseif (str_contains($tipo_norm, 'cowork')) {
        $contagem_categorias['Coworks'] += $total;
    } else {
        $label_extra = ucfirst($row['tipo'] ?: 'Outros');
        $contagem_categorias[$label_extra] = ($contagem_categorias[$label_extra] ?? 0) + $total;
    }
}

$chart_labels = json_encode(array_keys($contagem_categorias));
$chart_values = json_encode(array_values($contagem_categorias));

// Qualidade Média Global da Plataforma (Para Gráfico de Barras)
$medias_globais = $pdo->query("
    SELECT 
        AVG(nota_ruido) as avg_ruido, 
        AVG(nota_wifi) as avg_wifi, 
        AVG(nota_tomadas) as avg_tomadas, 
        AVG(nota_lotacao) as avg_lotacao 
    FROM reviews
")->fetch(PDO::FETCH_ASSOC);

$avg_r = round($medias_globais['avg_ruido'] ?? 0, 1);
$avg_w = round($medias_globais['avg_wifi'] ?? 0, 1);
$avg_t = round($medias_globais['avg_tomadas'] ?? 0, 1);
$avg_l = round($medias_globais['avg_lotacao'] ?? 0, 1);

// Engajamento: Top 5 Spots com mais Reviews
$top_spots = $pdo->query("
    SELECT s.nome, s.tipo, COUNT(r.id) as total_reviews 
    FROM spots s 
    JOIN reviews r ON s.id = r.spot_id 
    GROUP BY s.id 
    ORDER BY total_reviews DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>StudySpot | Admin Analytics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-gray-50 text-gray-900">
    
    <nav class="bg-white shadow-sm p-4 mb-8">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold text-indigo-600">Dashboard StudySpot</h1>
            <a href="index.php" class="text-sm font-medium text-gray-500 hover:text-indigo-600 transition-colors">← Voltar ao Mapa</a>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-4">
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-5 rounded-2xl shadow-sm border-l-4 border-indigo-500">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Utilizadores</p>
                <p class="text-3xl font-bold text-gray-800"><?= $count_users ?></p>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border-l-4 border-green-500">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Spots Ativos</p>
                <p class="text-3xl font-bold text-gray-800"><?= $count_spots ?></p>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border-l-4 border-blue-500">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Avaliações</p>
                <p class="text-3xl font-bold text-gray-800"><?= $count_reviews ?></p>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border-l-4 border-yellow-500">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Pendentes</p>
                <p class="text-3xl font-bold text-gray-800"><?= $count_pending ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h2 class="font-bold text-lg text-gray-800 mb-4">Distribuição de Oferta (Spots)</h2>
                <div class="h-64 flex justify-center">
                    <canvas id="graficoTipos"></canvas>
                </div>
                <p class="text-xs text-gray-400 text-center mt-2 italic">Mostra em que tipo de espaços a nossa base de dados é mais forte.</p>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h2 class="font-bold text-lg text-gray-800 mb-4">Qualidade Média da Plataforma (1 a 5)</h2>
                <div class="h-64">
                    <canvas id="graficoQualidade"></canvas>
                </div>
                <p class="text-xs text-gray-400 text-center mt-2 italic">Média global agregada de todas as avaliações submetidas.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-12">
            
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 lg:col-span-1">
                <h2 class="font-bold text-lg text-gray-800 mb-4">Locais com mais Interação</h2>
                <?php if (empty($top_spots)): ?>
                    <p class="text-sm text-gray-400 italic">Ainda não existem avaliações suficientes.</p>
                <?php else: ?>
                    <ul class="divide-y divide-gray-100">
                        <?php foreach ($top_spots as $ts): ?>
                        <li class="py-3 flex justify-between items-center">
                            <div>
                                <p class="font-bold text-sm text-gray-800 line-clamp-1"><?= htmlspecialchars($ts['nome']) ?></p>
                                <span class="text-[10px] text-gray-500 uppercase"><?= htmlspecialchars($ts['tipo']) ?></span>
                            </div>
                            <span class="bg-indigo-50 text-indigo-700 font-bold px-2 py-1 rounded text-xs">
                                <?= $ts['total_reviews'] ?> reviews
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="lg:col-span-2">
                <h2 class="font-bold text-2xl text-gray-800 mb-4">Fila de Aprovação (<?= $count_pending ?>)</h2>
                <div id="lista-pendentes" class="grid grid-cols-1 sm:grid-cols-2 gap-4"></div>
            </div>
        </div>
    </main>

    <script>
        // Gráfico 1: Proporções (Pie/Doughnut)
        new Chart(document.getElementById('graficoTipos').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?= $chart_labels ?>,
                datasets: [{
                    data: <?= $chart_values ?>,
                    backgroundColor: ['#f59e0b', '#10b981', '#4f46e5', '#ec4899', '#06b6d4'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // Gráfico 2: Qualidade (Barras)
        new Chart(document.getElementById('graficoQualidade').getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Ruído (Silêncio)', 'Wi-Fi', 'Tomadas', 'Lotação'],
                datasets: [{
                    label: 'Classificação Média',
                    data: [<?= $avg_r ?>, <?= $avg_w ?>, <?= $avg_t ?>, <?= $avg_l ?>],
                    backgroundColor: 'rgba(79, 70, 229, 0.2)',
                    borderColor: 'rgba(79, 70, 229, 1)',
                    borderWidth: 2,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 5 }
                },
                plugins: { legend: { display: false } }
            }
        });

        // Lógica de Aprovação de Spots 
        async function carregarPendentes() {
            const res = await fetch('api/admin_get_pending.php');
            const spots = await res.json();
            const lista = document.getElementById('lista-pendentes');
            
            if(!Array.isArray(spots) || spots.length === 0) {
                lista.innerHTML = `
                    <div class="col-span-full bg-white p-8 rounded-2xl border border-dashed border-gray-300 text-center">
                        <p class="text-gray-400 italic">Não há novos locais pendentes.</p>
                    </div>`;
                return;
            }

            lista.innerHTML = spots.map(s => {
                const imgHTML = s.imagem_url 
                    ? `<img src="${s.imagem_url}" class="w-full h-32 object-cover rounded-t-2xl border-b border-gray-100">`
                    : `<div class="w-full h-32 bg-gray-100 flex items-center justify-center rounded-t-2xl border-b border-gray-200"><span class="text-gray-400 text-xs font-bold uppercase tracking-widest">Sem Imagem</span></div>`;

                return `
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 flex flex-col">
                    ${imgHTML}
                    <div class="p-4 flex-1 flex flex-col">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="font-bold text-sm text-gray-800 line-clamp-1">${s.nome}</h3>
                            <span class="text-[10px] bg-yellow-100 text-yellow-700 px-2 py-1 rounded font-bold uppercase shrink-0">${s.tipo}</span>
                        </div>
                        <p class="text-xs text-gray-600 mb-4 line-clamp-2 italic">"${s.descricao}"</p>
                        <div class="mt-auto flex gap-2 pt-3 border-t border-gray-50">
                            <button onclick="decidir(${s.id}, 1)" class="flex-1 bg-green-50 text-green-700 hover:bg-green-600 hover:text-white py-2 rounded-lg text-xs font-bold transition-colors">Aprovar</button>
                            <button onclick="decidir(${s.id}, 2)" class="flex-1 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white py-2 rounded-lg text-xs font-bold transition-colors">Rejeitar</button>
                        </div>
                    </div>
                </div>
                `;
            }).join('');
        }

        async function decidir(id, status) {
            const fd = new FormData();
            fd.append('id', id);
            fd.append('status', status);
            await fetch('api/admin_update_status.php', { method: 'POST', body: fd });
            location.reload(); 
        }

        carregarPendentes();
    </script>
</body>
</html>