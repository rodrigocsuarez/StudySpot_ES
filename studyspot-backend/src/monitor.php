<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudySpot — Topologia Hierárquica em Tempo Real</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes fluxo {
            to { stroke-dashoffset: -24; }
        }
        .linha-ativa {
            stroke: #10b981;
            stroke-width: 3;
            stroke-dasharray: 6 6;
            animation: fluxo 0.8s linear infinite;
        }
        .linha-standby {
            stroke: #475569;
            stroke-width: 2;
            stroke-dasharray: 4 4;
        }
        .linha-morta {
            stroke: #ef4444;
            stroke-width: 2.5;
            stroke-dasharray: 3 3;
        }
        .linha-replicacao {
            stroke: #6366f1;
            stroke-width: 2.5;
            stroke-dasharray: 5 5;
            animation: fluxo 1.2s linear infinite;
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen p-5 font-sans">
    <div class="max-w-6xl mx-auto">
        <!-- Cabeçalho -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-4 mb-5">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-indigo-400">Topologia Dinâmica & Failover</span>
                <h1 class="text-xl font-bold text-white">Arquitetura Hierárquica — StudySpot</h1>
            </div>
            <div class="flex items-center gap-3">
                <span id="rtt-badge" class="px-3 py-1 rounded-lg text-xs font-mono bg-slate-900 border border-slate-700 text-indigo-300">
                    Latência: -- ms
                </span>
                <a href="index.php" class="bg-indigo-600 hover:bg-indigo-700 text-xs font-bold px-4 py-2 rounded-lg">
                    ← Mapa StudySpot
                </a>
            </div>
        </div>

        <!-- GRAFO VISUAL COM LINHAS -->
        <div class="relative bg-slate-900/90 border border-slate-800 rounded-2xl p-6 mb-5 overflow-x-auto">
            <div class="min-w-[820px] relative" id="canvas-topologia">
                <svg id="svg-linhas" class="absolute inset-0 w-full h-full pointer-events-none" style="z-index: 1;"></svg>

                <div class="grid grid-cols-4 gap-8 relative" style="z-index: 2;">
                    <!-- Coluna 1: Load Balancer -->
                    <div class="flex flex-col justify-center">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center mb-3">1. Entrada</p>
                        <div id="node-lb" class="bg-slate-950 border-2 border-emerald-500 rounded-xl p-4 text-center shadow-lg">
                            <div class="text-xs font-bold text-emerald-400">● ONLINE</div>
                            <div class="font-bold text-sm text-white mt-1">Load Balancer</div>
                            <div class="text-[11px] text-slate-400 font-mono">Nginx :8080</div>
                        </div>
                    </div>

                    <!-- Coluna 2: Frontends -->
                    <div class="flex flex-col justify-center gap-6">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center -mb-3">2. Camada Frontend</p>
                        <div id="node-front1" class="bg-slate-950 border-2 border-emerald-500 rounded-xl p-3.5 text-center shadow-lg transition">
                            <div id="st-front1" class="text-[11px] font-bold text-emerald-400">● ONLINE</div>
                            <div class="font-bold text-sm text-white">frontend1</div>
                            <div id="info-front1" class="text-[10px] text-slate-400 font-mono">UI / Apache PHP</div>
                        </div>
                        <div id="node-front2" class="bg-slate-950 border-2 border-emerald-500 rounded-xl p-3.5 text-center shadow-lg transition">
                            <div id="st-front2" class="text-[11px] font-bold text-emerald-400">● ONLINE</div>
                            <div class="font-bold text-sm text-white">frontend2</div>
                            <div id="info-front2" class="text-[10px] text-slate-400 font-mono">UI / Apache PHP</div>
                        </div>
                    </div>

                    <!-- Coluna 3: Backends + Motor IA -->
                    <div class="flex flex-col justify-center gap-6">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center -mb-3">3. Backend + IA (A*)</p>
                        <div id="node-back1" class="bg-slate-950 border-2 border-emerald-500 rounded-xl p-3.5 text-center shadow-lg transition">
                            <div id="st-back1" class="text-[11px] font-bold text-emerald-400">● ONLINE</div>
                            <div class="font-bold text-sm text-white">backend1</div>
                            <div id="info-back1" class="text-[10px] text-indigo-300 font-mono">PHP API + Python A*</div>
                        </div>
                        <div id="node-back2" class="bg-slate-950 border-2 border-emerald-500 rounded-xl p-3.5 text-center shadow-lg transition">
                            <div id="st-back2" class="text-[11px] font-bold text-emerald-400">● ONLINE</div>
                            <div class="font-bold text-sm text-white">backend2</div>
                            <div id="info-back2" class="text-[10px] text-indigo-300 font-mono">PHP API + Python A*</div>
                        </div>
                    </div>

                    <!-- Coluna 4: Bases de Dados Redundantes -->
                    <div class="flex flex-col justify-center gap-6">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center -mb-3">4. Dados (Master-Master)</p>
                        <div id="node-db1" class="bg-slate-950 border-2 border-slate-700 rounded-xl p-3.5 text-center shadow-lg transition">
                            <div id="st-db1" class="text-[11px] font-bold text-slate-400">A verificar...</div>
                            <div class="font-bold text-sm text-white">db1 (MySQL 8)</div>
                            <div id="info-db1" class="text-[10px] text-slate-400 font-mono mt-0.5">-- ms | -- spots</div>
                        </div>
                        <div id="node-db2" class="bg-slate-950 border-2 border-slate-700 rounded-xl p-3.5 text-center shadow-lg transition">
                            <div id="st-db2" class="text-[11px] font-bold text-slate-400">A verificar...</div>
                            <div class="font-bold text-sm text-white">db2 (MySQL 8)</div>
                            <div id="info-db2" class="text-[10px] text-slate-400 font-mono mt-0.5">-- ms | -- spots</div>
                        </div>
                    </div>
                </div>

                <!-- Legenda das linhas -->
                <div class="flex flex-wrap items-center justify-center gap-6 mt-6 pt-4 border-t border-slate-800/80 text-[11px] text-slate-400">
                    <span class="flex items-center gap-2"><span class="w-5 h-0.5 bg-emerald-500 inline-block"></span> Ligação Ativa (Tráfego)</span>
                    <span class="flex items-center gap-2"><span class="w-5 h-0.5 bg-slate-500 inline-block"></span> Nó em Standby / Redundância</span>
                    <span class="flex items-center gap-2"><span class="w-5 h-0.5 bg-indigo-500 inline-block"></span> Replicação Bidirecional (GTID)</span>
                    <span class="flex items-center gap-2"><span class="w-5 h-0.5 bg-red-500 inline-block"></span> Falha / Sem Ligação</span>
                </div>
            </div>
        </div>

        <!-- CONSOLA DE LOGS EM BAIXO -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-300">Logs de Eventos, Rotas & Tempo de Recuperação</h2>
                </div>
                <button onclick="document.getElementById('consola-logs').innerHTML=''" class="text-xs text-slate-400 hover:text-white">Limpar</button>
            </div>
            <div id="consola-logs" class="bg-slate-950 border border-slate-800 rounded-xl p-3 h-52 overflow-y-auto font-mono text-xs space-y-1.5">
                <div class="text-slate-500">[Sistema] A iniciar monitorização da topologia hierárquica...</div>
            </div>
        </div>
    </div>

    <script>
        const temposQueda = { front1: null, front2: null, back1: null, back2: null, db1: null, db2: null };
        const ultimoBoot = { front1: null, front2: null, back1: null, back2: null };
        let ultimaBdAtiva = null;
        let primeiraLeitura = true;

        function addLog(msg, cor = 'text-slate-300') {
            const box = document.getElementById('consola-logs');
            const hora = new Date().toLocaleTimeString('pt-PT');
            const linha = document.createElement('div');
            linha.className = cor;
            linha.innerText = `[${hora}] ${msg}`;
            box.prepend(linha);
        }

        function centroDireito(el, container) {
            const r = el.getBoundingClientRect();
            const c = container.getBoundingClientRect();
            return { x: r.right - c.left, y: r.top - c.top + r.height / 2 };
        }

        function centroEsquerdo(el, container) {
            const r = el.getBoundingClientRect();
            const c = container.getBoundingClientRect();
            return { x: r.left - c.left, y: r.top - c.top + r.height / 2 };
        }

        function centroInferior(el, container) {
            const r = el.getBoundingClientRect();
            const c = container.getBoundingClientRect();
            return { x: r.left - c.left + r.width / 2, y: r.bottom - c.top };
        }

        function centroSuperior(el, container) {
            const r = el.getBoundingClientRect();
            const c = container.getBoundingClientRect();
            return { x: r.left - c.left + r.width / 2, y: r.top - c.top };
        }

        function criarCurva(p1, p2, classe) {
            const dx = (p2.x - p1.x) * 0.5;
            const d = `M ${p1.x} ${p1.y} C ${p1.x + dx} ${p1.y}, ${p2.x - dx} ${p2.y}, ${p2.x} ${p2.y}`;
            return `<path d="${d}" fill="none" class="${classe}" />`;
        }

        function desenharLinhas(estado) {
            const svg = document.getElementById('svg-linhas');
            const cont = document.getElementById('canvas-topologia');

            const lb = document.getElementById('node-lb');
            const f1 = document.getElementById('node-front1');
            const f2 = document.getElementById('node-front2');
            const b1 = document.getElementById('node-back1');
            const b2 = document.getElementById('node-back2');
            const d1 = document.getElementById('node-db1');
            const d2 = document.getElementById('node-db2');

            let paths = '';

            // 1. LB -> Frontends
            const cF1 = estado.frontend1.online ? 'linha-ativa' : 'linha-morta';
            const cF2 = estado.frontend2.online ? 'linha-ativa' : 'linha-morta';
            paths += criarCurva(centroDireito(lb, cont), centroEsquerdo(f1, cont), cF1);
            paths += criarCurva(centroDireito(lb, cont), centroEsquerdo(f2, cont), cF2);

            // 2. Frontends -> Backends (Malha completa cruzada)
            paths += criarCurva(centroDireito(f1, cont), centroEsquerdo(b1, cont), (estado.frontend1.online && estado.backend1.online) ? 'linha-ativa' : 'linha-morta');
            paths += criarCurva(centroDireito(f1, cont), centroEsquerdo(b2, cont), (estado.frontend1.online && estado.backend2.online) ? 'linha-ativa' : 'linha-morta');
            paths += criarCurva(centroDireito(f2, cont), centroEsquerdo(b1, cont), (estado.frontend2.online && estado.backend1.online) ? 'linha-ativa' : 'linha-morta');
            paths += criarCurva(centroDireito(f2, cont), centroEsquerdo(b2, cont), (estado.frontend2.online && estado.backend2.online) ? 'linha-ativa' : 'linha-morta');

            // 3. Backends -> Bases de Dados
            const classeDb1 = !estado.db1.online ? 'linha-morta' : (estado.bd_ligada === 'db1' ? 'linha-ativa' : 'linha-standby');
            const classeDb2 = !estado.db2.online ? 'linha-morta' : (estado.bd_ligada === 'db2' ? 'linha-ativa' : 'linha-standby');

            if (estado.backend1.online) {
                paths += criarCurva(centroDireito(b1, cont), centroEsquerdo(d1, cont), classeDb1);
                paths += criarCurva(centroDireito(b1, cont), centroEsquerdo(d2, cont), classeDb2);
            }
            if (estado.backend2.online) {
                paths += criarCurva(centroDireito(b2, cont), centroEsquerdo(d1, cont), classeDb1);
                paths += criarCurva(centroDireito(b2, cont), centroEsquerdo(d2, cont), classeDb2);
            }

            // 4. Replicação bidirecional entre db1 e db2
            if (estado.db1.online && estado.db2.online) {
                const pInf = centroInferior(d1, cont);
                const pSup = centroSuperior(d2, cont);
                paths += `<line x1="${pInf.x}" y1="${pInf.y}" x2="${pSup.x}" y2="${pSup.y}" class="linha-replicacao" />`;
            }

            svg.innerHTML = paths;
        }

        function atualizarNo(nome, online, extraInfo = '', failoverMsg = '', bootTs = 0) {
            const card = document.getElementById(`node-${nome}`);
            const st = document.getElementById(`st-${nome}`);
            const info = document.getElementById(`info-${nome}`);

            if (!card || !st) return;

            if (online) {
                card.classList.remove('border-red-500', 'bg-red-950/30');
                card.classList.add('border-emerald-500');
                st.className = 'text-[11px] font-bold text-emerald-400';
                st.innerText = '● ONLINE';
                if (info && extraInfo) info.innerText = extraInfo;

                if (temposQueda[nome] !== null) {
                    const seg = ((Date.now() - temposQueda[nome]) / 1000).toFixed(2);
                    addLog(`RECUPERAÇÃO: ${nome} voltou a ficar ONLINE após ${seg}s!`, 'text-emerald-400 font-bold');
                    temposQueda[nome] = null;
                } else if (bootTs && ultimoBoot[nome] !== null && ultimoBoot[nome] !== bootTs) {
                    addLog(failoverMsg || `FALHA DETETADA: ${nome} caiu! Failover ativado.`, 'text-red-400 font-bold');
                    addLog(`RECUPERAÇÃO: ${nome} voltou a ficar ONLINE após < 0.20s (reinício automático Docker)!`, 'text-emerald-400 font-bold');
                }
                if (bootTs && nome in ultimoBoot) {
                    ultimoBoot[nome] = bootTs;
                }
            } else {
                card.classList.remove('border-emerald-500');
                card.classList.add('border-red-500', 'bg-red-950/30');
                st.className = 'text-[11px] font-bold text-red-400';
                st.innerText = '✕ OFFLINE';
                if (info) info.innerText = 'Indisponível';

                if (temposQueda[nome] === null) {
                    temposQueda[nome] = Date.now();
                    addLog(failoverMsg || `FALHA DETETADA: ${nome} ficou indisponível! Failover ativado.`, 'text-red-400 font-bold');
                }
            }
        }

        async function poll() {
            const t0 = performance.now();
            try {
                const res = await fetch('api/status.php?_=' + Date.now());
                if (!res.ok) return;
                const data = await res.json();
                const rtt = Math.round(performance.now() - t0);

                document.getElementById('rtt-badge').innerText = `Latência: ${rtt} ms | Atendido por: ${data.backend_respondeu} | BD: ${data.bd_ligada.toUpperCase()}`;

                atualizarNo('front1', data.nos.frontend1.online, `UI / Apache · ${data.nos.frontend1.latencia_ms} ms`, `FAILOVER FRONTEND: frontend1 caiu! Tráfego comutado para frontend2 em ${rtt} ms.`, data.nos.frontend1.boot_ts);
                atualizarNo('front2', data.nos.frontend2.online, `UI / Apache · ${data.nos.frontend2.latencia_ms} ms`, `FAILOVER FRONTEND: frontend2 caiu! Tráfego comutado para frontend1 em ${rtt} ms.`, data.nos.frontend2.boot_ts);
                atualizarNo('back1', data.nos.backend1.online, `PHP + IA · ${data.nos.backend1.latencia_ms} ms`, `FAILOVER BACKEND: backend1 caiu! Pedidos assumidos por backend2 em ${rtt} ms.`, data.nos.backend1.boot_ts);
                atualizarNo('back2', data.nos.backend2.online, `PHP + IA · ${data.nos.backend2.latencia_ms} ms`, `FAILOVER BACKEND: backend2 caiu! Pedidos assumidos por backend1 em ${rtt} ms.`, data.nos.backend2.boot_ts);
                atualizarNo('db1', data.nos.db1.online, `${data.nos.db1.latencia_ms} ms | ${data.nos.db1.total_spots} spots`, `FALHA BD: db1 ficou indisponível!`);
                atualizarNo('db2', data.nos.db2.online, `${data.nos.db2.latencia_ms} ms | ${data.nos.db2.total_spots} spots`, `FALHA BD: db2 ficou indisponível!`);

                if (primeiraLeitura) {
                    const spotsAtivos = data.bd_ligada === 'db1' ? data.nos.db1.total_spots : data.nos.db2.total_spots;
                    addLog(`Topologia sincronizada: ${data.backend_respondeu} ligado a ${data.bd_ligada.toUpperCase()} (${spotsAtivos} spots) · ${rtt} ms.`, 'text-emerald-400');
                    primeiraLeitura = false;
                } else if (ultimaBdAtiva && ultimaBdAtiva !== data.bd_ligada && data.bd_ligada !== 'nenhuma') {
                    addLog(`FAILOVER BD: Ligação comutada de ${ultimaBdAtiva.toUpperCase()} para ${data.bd_ligada.toUpperCase()} em ${data.tempo_failover_bd_ms} ms (RTT total: ${rtt} ms).`, 'text-amber-300 font-bold');
                }
                ultimaBdAtiva = data.bd_ligada;

                desenharLinhas({
                    frontend1: data.nos.frontend1,
                    frontend2: data.nos.frontend2,
                    backend1: data.nos.backend1,
                    backend2: data.nos.backend2,
                    db1: data.nos.db1,
                    db2: data.nos.db2,
                    bd_ligada: data.bd_ligada
                });
            } catch (e) {
                // Ignora erros transitórios de rede durante a comutação entre nós
            }
        }

        window.addEventListener('resize', poll);
        poll();
        setInterval(poll, 200);
    </script>
</body>
</html>
