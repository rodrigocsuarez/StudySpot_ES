<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre o StudySpot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex flex-col">

    <nav class="bg-white shadow-sm p-4">
        <div class="max-w-4xl mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold text-indigo-600 tracking-tight">StudySpot</h1>
            <a href="index.php" class="text-sm font-bold hover:text-indigo-600 text-gray-700 px-4 py-2 rounded-lg transition">← Voltar ao Mapa</a>
        </div>
    </nav>

    <main class="flex-1 max-w-4xl mx-auto w-full p-6 my-8">
        
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 md:p-12">
            
            <h2 class="text-3xl font-bold text-gray-800 mb-6">Encontrar o local perfeito não tem de ser tentativa e erro.</h2>
            
            <p class="text-gray-600 mb-10 leading-relaxed text-lg">
                O StudySpot nasceu de uma frustração simples: a qualidade de um espaço de estudo é altamente subjetiva. Para alguns, o silêncio absoluto é essencial; para outros, o ruído de fundo de um café ajuda na concentração. As plataformas tradicionais recomendam locais com base em classificações gerais (de 1 a 5 estrelas), ignorando as tuas necessidades específicas.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
                <div class="bg-indigo-50 p-6 rounded-2xl border border-indigo-100">
                    <div class="text-3xl mb-3">🌍</div>
                    <h3 class="font-bold text-indigo-800 text-lg mb-2">Crowdsourcing Georreferenciado</h3>
                    <p class="text-sm text-indigo-700 leading-relaxed">
                        A plataforma é alimentada pela comunidade. Qualquer utilizador registado pode adicionar Cafés, Bibliotecas ou espaços de Cowork ao mapa e avaliar 4 métricas rigorosas: Ruído, Wi-Fi, Tomadas e Lotação.
                    </p>
                </div>

                <div class="bg-green-50 p-6 rounded-2xl border border-green-100">
                    <div class="text-3xl mb-3">🧠</div>
                    <h3 class="font-bold text-green-800 text-lg mb-2">Motor de Decisão Estatística</h3>
                    <p class="text-sm text-green-700 leading-relaxed">
                        Não mostramos o que é "melhor no geral", mostramos o que é melhor para ti. Através de um cálculo baseado na <strong>Distância de Manhattan</strong>, o nosso servidor cruza o teu perfil de utilizador com as médias aritméticas de cada espaço.
                    </p>
                </div>
            </div>

            <hr class="border-gray-100 mb-8">

            <h3 class="font-bold text-xl text-gray-800 mb-4">Como funciona o teu "Match"?</h3>
            <ul class="space-y-4 text-gray-600">
                <li class="flex items-start">
                    <span class="bg-indigo-100 text-indigo-600 font-bold w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5 mr-3">1</span>
                    <p>No teu <strong>Perfil</strong>, defines as tuas preferências de estudo em quatro eixos (ex: precisas de muitas tomadas e não te importas com ruído).</p>
                </li>
                <li class="flex items-start">
                    <span class="bg-indigo-100 text-indigo-600 font-bold w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5 mr-3">2</span>
                    <p>O nosso algoritmo subtrai as tuas expectativas à realidade estatística de cada espaço na base de dados, calculando o desvio absoluto.</p>
                </li>
                <li class="flex items-start">
                    <span class="bg-indigo-100 text-indigo-600 font-bold w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5 mr-3">3</span>
                    <p>O resultado é convertido numa percentagem (a badge <strong>🎯 Match</strong>) e a lista de locais que vês no mapa é ordenada nativamente do maior grau de compatibilidade para o menor.</p>
                </li>
            </ul>

        </div>
    </main>

    <footer class="bg-white border-t border-gray-200 py-6 text-center">
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Projeto Académico &bull; Engenharia Informática &bull; 2026</p>
    </footer>

</body>
</html>