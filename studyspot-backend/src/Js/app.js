window.spotsAtuais = []; 
let todosOsSpots = []; 
let filtroAtual = 'Todos';

const mapa = L.map('meuMapa').setView([38.7223, -9.1393], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(mapa);

// Delimitação visual da área de estudo coberta pelo grafo A* (Moscavide / Parque das Nações)
L.circle([38.7735, -9.0998], {
    radius: 750,
    color: '#4f46e5',
    weight: 2,
    dashArray: '6, 8',
    fillColor: '#4f46e5',
    fillOpacity: 0.04,
    interactive: false
}).addTo(mapa);

let gpsLat = 38.7223;
let gpsLng = -9.1393;
let minhaLatAtual = gpsLat;
let minhaLngAtual = gpsLng;
let marcadorGps = null;

let origemManualAtiva = false;
let marcadorOrigemManual = null;
let manualLat = 38.7685;
let manualLng = -9.1025;
let destinoAtualCoords = null;

const iconeOrigemManual = L.divIcon({
    className: '',
    html: '<div style="background:#16a34a;color:#fff;width:28px;height:28px;border-radius:9999px;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.35);font-size:14px;cursor:grab;">🚶</div>',
    iconSize: [28, 28],
    iconAnchor: [14, 14]
});

function alternarOrigemManual(ativar) {
    origemManualAtiva = ativar;
    const label = document.getElementById('label-modo-origem');

    if (ativar) {
        if (label) label.innerText = '🚶 Partida Manual';

        if (!marcadorOrigemManual) {
            marcadorOrigemManual = L.marker([manualLat, manualLng], {
                draggable: true,
                icon: iconeOrigemManual
            }).bindPopup('<strong>Partida Manual</strong><br>Arrasta este ícone para simular outra origem!');

            marcadorOrigemManual.on('dragend', function() {
                const pos = marcadorOrigemManual.getLatLng();
                manualLat = pos.lat;
                manualLng = pos.lng;
                minhaLatAtual = manualLat;
                minhaLngAtual = manualLng;
                if (destinoAtualCoords) {
                    desenharRotaAteSpot(destinoAtualCoords[0], destinoAtualCoords[1]);
                }
            });
        }

        marcadorOrigemManual.addTo(mapa).openPopup();
        minhaLatAtual = manualLat;
        minhaLngAtual = manualLng;
        mapa.flyTo([manualLat, manualLng], 15, { duration: 0.6 });
    } else {
        if (label) label.innerText = '📍 GPS Atual';

        if (marcadorOrigemManual) {
            mapa.removeLayer(marcadorOrigemManual);
        }

        minhaLatAtual = gpsLat;
        minhaLngAtual = gpsLng;
        mapa.flyTo([gpsLat, gpsLng], 14, { duration: 0.6 });
    }

    if (destinoAtualCoords) {
        desenharRotaAteSpot(destinoAtualCoords[0], destinoAtualCoords[1]);
    }
}

if ("geolocation" in navigator) {
    navigator.geolocation.getCurrentPosition(
        posicao => {
            gpsLat = posicao.coords.latitude;
            gpsLng = posicao.coords.longitude;

            if (!origemManualAtiva) {
                minhaLatAtual = gpsLat;
                minhaLngAtual = gpsLng;
                mapa.setView([minhaLatAtual, minhaLngAtual], 14);
            }

            if (marcadorGps) mapa.removeLayer(marcadorGps);
            marcadorGps = L.circleMarker([gpsLat, gpsLng], {
                color: '#16a34a', fillColor: '#16a34a', fillOpacity: 0.5, radius: 8
            }).addTo(mapa).bindPopup("Estás aqui!");
            if (!origemManualAtiva) marcadorGps.openPopup();
        },
        erro => {
            console.warn("Localização falhou ou foi recusada. Mantém a vista padrão.");
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}

let layerMarcadores = L.layerGroup().addTo(mapa);

let rotaAtualLayer = null;
let passosRotaAtual = [];
let indicePassoAtual = 0;
let marcadorPassoAtual = null;

function mostrarPassoAtual(fazerZoom = true) {
    if (!passosRotaAtual.length) return;
    const passo = passosRotaAtual[indicePassoAtual];

    document.getElementById('nav-contador').innerText = `Passo ${indicePassoAtual + 1} de ${passosRotaAtual.length}`;
    document.getElementById('nav-instrucao').innerText = passo.instrucao;
    document.getElementById('nav-dist-passo').innerText = passo.distancia_m > 0 ? `${passo.distancia_m} m` : 'Destino';

    document.getElementById('btn-passo-anterior').disabled = indicePassoAtual === 0;
    document.getElementById('btn-passo-seguinte').disabled = indicePassoAtual === passosRotaAtual.length - 1;

    if (marcadorPassoAtual) {
        mapa.removeLayer(marcadorPassoAtual);
    }

    marcadorPassoAtual = L.circleMarker([passo.lat, passo.lng], {
        color: '#ffffff',
        weight: 3,
        fillColor: '#f97316',
        fillOpacity: 1,
        radius: 9
    }).addTo(mapa).bindPopup(`<strong>Passo ${indicePassoAtual + 1}</strong><br>${passo.instrucao}`);

    if (fazerZoom) {
        mapa.flyTo([passo.lat, passo.lng], 18, { duration: 0.7 });
        marcadorPassoAtual.openPopup();
    }
}

function mudarPasso(delta) {
    const novoIndice = indicePassoAtual + delta;
    if (novoIndice < 0 || novoIndice >= passosRotaAtual.length) return;
    indicePassoAtual = novoIndice;
    mostrarPassoAtual(true);
}

function verRotaToda() {
    if (rotaAtualLayer) {
        mapa.fitBounds(rotaAtualLayer.getBounds(), { padding: [50, 50] });
    }
}

function fecharNavegacao() {
    document.getElementById('painel-navegacao').classList.add('hidden');
    if (rotaAtualLayer) {
        mapa.removeLayer(rotaAtualLayer);
        rotaAtualLayer = null;
    }
    if (marcadorPassoAtual) {
        mapa.removeLayer(marcadorPassoAtual);
        marcadorPassoAtual = null;
    }
    passosRotaAtual = [];
    indicePassoAtual = 0;
    destinoAtualCoords = null;
}

async function desenharRotaAteSpot(latDestino, lngDestino) {
    destinoAtualCoords = [latDestino, lngDestino];
    try {
        const resposta = await fetch('/api/calculate-route', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                origem: [minhaLatAtual, minhaLngAtual],
                destino: [latDestino, lngDestino]
            })
        });
        const dados = await resposta.json();

        if (dados.sucesso) {
            if (rotaAtualLayer && typeof mapa !== 'undefined') {
                mapa.removeLayer(rotaAtualLayer);
            }

            const coordenadas = dados.caminho.map(p => [p.lat, p.lng]);

            if (typeof mapa !== 'undefined') {
                rotaAtualLayer = L.polyline(coordenadas, {
                    color: '#4f46e5',
                    weight: 5,
                    opacity: 0.85
                }).addTo(mapa);

                mapa.fitBounds(rotaAtualLayer.getBounds(), { padding: [60, 60] });
            }

            // Atualizar painel de navegação passo a passo (Citymapper)
            passosRotaAtual = dados.passos || [];
            indicePassoAtual = 0;

            const painel = document.getElementById('painel-navegacao');
            if (painel && passosRotaAtual.length > 0) {
                const distKm = dados.distancia_metros >= 1000
                    ? `${(dados.distancia_metros / 1000).toFixed(2)} km`
                    : `${Math.round(dados.distancia_metros)} m`;
                document.getElementById('nav-resumo-ia').innerText = `${distKm} · Custo A*: ${dados.custo}`;
                document.getElementById('nav-nos-ia').innerText = `IA (A*): ${(dados.nos_rota || []).join(' → ')}`;
                painel.classList.remove('hidden');
                mostrarPassoAtual(false);
            }
        }
    } catch (erro) {
        console.error("Erro ao comunicar com o microsserviço de rotas Python:", erro);
    }
}

async function carregarSpots() {
    try {
        const res = await fetch('api/get_spots.php');
        todosOsSpots = await res.json();
        
        window.spotsAtuais = todosOsSpots; 
        
        aplicarFiltrosEDesenhar(); 
    } catch (erro) {
        console.error("Erro a carregar spots:", erro);
        document.getElementById('lista-spots').innerHTML = '<p class="text-red-500 text-sm">Erro ao carregar os dados.</p>';
    }
}

function mudarFiltro(tipo, btnClicado) {
    filtroAtual = tipo;

    document.querySelectorAll('.btn-filtro').forEach(btn => {
        btn.classList.remove('bg-indigo-600', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
    });
    
    btnClicado.classList.remove('bg-gray-200', 'text-gray-700');
    btnClicado.classList.add('bg-indigo-600', 'text-white');

    aplicarFiltrosEDesenhar();
}

function aplicarFiltrosEDesenhar() {
    layerMarcadores.clearLayers(); 
    const listaSpots = document.getElementById('lista-spots');
    listaSpots.innerHTML = ''; 

    let spotsFiltrados = todosOsSpots;
    if (filtroAtual !== 'Todos') {
        spotsFiltrados = todosOsSpots.filter(spot => spot.tipo === filtroAtual);
    }

    if (spotsFiltrados.length === 0) {
        listaSpots.innerHTML = '<p class="text-gray-500 text-sm text-center py-4">Nenhum local encontrado para esta categoria.</p>';
        return;
    }

    spotsFiltrados.forEach(spot => {
        const marcador = L.marker([spot.lat, spot.lng]).bindPopup(`
            <div class="text-center">
                <strong class="block mb-1">${spot.nome}</strong>
                <button onclick="abrirDetalhes(${spot.id})" class="text-xs bg-indigo-600 text-white px-2 py-1 rounded">Ver Espaço</button>
            </div>
        `);
        layerMarcadores.addLayer(marcador);

        const ruido = spot.media_ruido > 0 ? parseFloat(spot.media_ruido).toFixed(1) : '-';
        const tomadas = spot.media_tomadas > 0 ? parseFloat(spot.media_tomadas).toFixed(1) : '-';
        const wifi = spot.media_wifi > 0 ? parseFloat(spot.media_wifi).toFixed(1) : '-';
        const lotacao = spot.media_lotacao > 0 ? parseFloat(spot.media_lotacao).toFixed(1) : '-';

        const imagemSpot = spot.imagem_url 
            ? `<img src="${spot.imagem_url}" class="w-full h-32 object-cover rounded-t-lg border-b border-gray-100">`
            : `<div class="w-full h-32 bg-indigo-50 flex items-center justify-center rounded-t-lg border-b border-indigo-100"><span class="text-indigo-300 text-xs font-bold uppercase tracking-widest">Sem Imagem</span></div>`;

        let badgeMatch = '';
        if (spot.match_score !== undefined && spot.match_score !== null && spot.match_score >= 0) {
            let corBadge = spot.match_score >= 80 ? 'bg-green-100 text-green-700 border-green-200' :
                           spot.match_score >= 50 ? 'bg-yellow-100 text-yellow-700 border-yellow-200' :
                           'bg-gray-100 text-gray-600 border-gray-200';

            badgeMatch = `<div class="mt-1 w-max inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide border ${corBadge}">
                🎯 ${spot.match_score}% Match
            </div>`;
        }

        listaSpots.innerHTML += `
            <div class="border border-gray-200 rounded-lg hover:shadow-md transition bg-white mb-3 flex flex-col">
                ${imagemSpot}
                <div class="p-4">
                    <div class="flex justify-between items-start mb-2">
                        <div class="flex flex-col">
                            <h4 class="font-bold text-gray-800 text-lg line-clamp-1">${spot.nome}</h4>
                            ${badgeMatch}
                        </div>
                        <span class="text-[10px] text-indigo-600 bg-indigo-50 px-2 py-1 rounded font-bold uppercase border border-indigo-100 shrink-0 ml-2">${spot.tipo}</span>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs text-gray-600 bg-gray-50 p-3 rounded-lg border border-gray-100">
                        <div class="flex items-center justify-between"><span>🤫 Ruído:</span> <strong>${ruido}</strong></div>
                        <div class="flex items-center justify-between"><span>🔋 Tomadas:</span> <strong>${tomadas}</strong></div>
                        <div class="flex items-center justify-between"><span>📶 Wi-Fi:</span> <strong>${wifi}</strong></div>
                        <div class="flex items-center justify-between"><span>👥 Lotação:</span> <strong>${lotacao}</strong></div>
                    </div>

                    <button onclick="abrirDetalhes(${spot.id})" class="mt-4 w-full bg-white border-2 border-indigo-600 text-indigo-600 hover:bg-indigo-50 font-bold py-2 rounded-lg transition shadow-sm">
                        Ver Detalhes
                    </button>
                </div>
            </div>
        `;
    });
}

async function abrirDetalhes(idProcurado) {
    const spot = window.spotsAtuais.find(s => s.id === idProcurado);
    if (!spot) return;

    document.getElementById('detalhes-nome').innerText = spot.nome;
    document.getElementById('detalhes-tipo').innerText = spot.tipo;
    document.getElementById('detalhes-descricao').innerText = spot.descricao || "Sem descrição disponível.";
    
    const imgContainer = document.getElementById('detalhes-imagem-container');
    const imgElement = document.getElementById('detalhes-imagem');
    const btnFecharSemImagem = document.getElementById('btn-fechar-sem-imagem');

    if (spot.imagem_url) {
        imgElement.src = spot.imagem_url;
        imgContainer.classList.remove('hidden');
        btnFecharSemImagem.classList.add('hidden');
    } else {
        imgContainer.classList.add('hidden');
        btnFecharSemImagem.classList.remove('hidden'); 
        imgElement.src = ''; 
    }

    document.getElementById('detalhes-ruido').innerText = parseFloat(spot.media_ruido || 0).toFixed(1);
    document.getElementById('detalhes-tomadas').innerText = parseFloat(spot.media_tomadas || 0).toFixed(1);
    document.getElementById('detalhes-wifi').innerText = parseFloat(spot.media_wifi || 0).toFixed(1);
    document.getElementById('detalhes-lotacao').innerText = parseFloat(spot.media_lotacao || 0).toFixed(1);

    document.getElementById('modal-detalhes').classList.remove('hidden');

    let modalContent = document.querySelector('#modal-detalhes .p-6');
    let btnTrajetoExistente = document.getElementById('btn-calcular-trajeto');
    if (!btnTrajetoExistente) {
        const divTrajeto = document.createElement('div');
        divTrajeto.innerHTML = `
            <button id="btn-calcular-trajeto" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-lg transition shadow-md mb-3 flex items-center justify-center gap-2">
                <span>📍</span> Calcular Trajeto (A*)
            </button>
        `;
        modalContent.insertBefore(divTrajeto, modalContent.firstChild);
    }

    document.getElementById('btn-calcular-trajeto').onclick = function() {
        fecharDetalhes();
        desenharRotaAteSpot(spot.lat, spot.lng);
    };

    const btnAvaliar = document.getElementById('btn-abrir-avaliacao');
    btnAvaliar.onclick = function() {
        if (!utilizadorLogado) {
            Swal.fire({
                icon: 'warning',
                title: 'Sessão Necessária',
                text: 'Precisas de iniciar sessão para avaliar um espaço.',
                confirmButtonColor: '#4f46e5'
            }).then(() => {
                window.location.href = 'login.php';
            });
            return;
        }
        document.getElementById('modal-spot-id').value = spot.id;
        document.getElementById('modal-nome-spot').innerText = spot.nome;
        document.getElementById('modal-detalhes').classList.add('hidden');
        document.getElementById('modal-avaliacao').classList.remove('hidden');
    };

    const listaComentarios = document.getElementById('lista-comentarios');
    listaComentarios.innerHTML = '<p class="text-xs text-gray-400 italic">A carregar...</p>';

    try {
        const resReviews = await fetch(`api/get_reviews.php?spot_id=${spot.id}`);
        const reviews = await resReviews.json();

        listaComentarios.innerHTML = '';
        if (reviews.length === 0) {
            listaComentarios.innerHTML = '<p class="text-xs text-gray-400 italic">Ainda não há comentários.</p>';
        } else {
            reviews.forEach(r => {
                const dataFormatada = new Date(r.data_review).toLocaleDateString('pt-PT', {day:'numeric', month:'short', year:'numeric'});
                
                listaComentarios.innerHTML += `
                    <div class="bg-gray-50 p-3 rounded border border-gray-100">
                        <div class="flex justify-between items-center mb-1">
                            <strong class="text-xs text-gray-800">${r.autor}</strong>
                            <span class="text-[10px] text-gray-400">${dataFormatada}</span>
                        </div>
                        ${r.comentario ? `<p class="text-xs text-gray-600 mt-1">"${r.comentario}"</p>` : ''}
                    </div>
                `;
            });
        }
    } catch (e) {
        listaComentarios.innerHTML = '<p class="text-xs text-red-400">Erro ao carregar comentários.</p>';
    }
}

function fecharDetalhes() {
    document.getElementById('modal-detalhes').classList.add('hidden');
}

function fecharModal() {
    document.getElementById('modal-avaliacao').classList.add('hidden');
    document.getElementById('form-review').reset();
}

const formReview = document.getElementById('form-review');
if (formReview) {
    formReview.addEventListener('submit', async function(e) {
        e.preventDefault();
        const dados = new FormData(this);

        try {
            const res = await fetch('api/submit_review.php', { method: 'POST', body: dados });
            const result = await res.json();

            if (result.sucesso) {
                fecharModal();
                carregarSpots(); 
                Swal.fire({
                    icon: 'success',
                    title: 'Avaliação Guardada',
                    text: 'Obrigado pelo teu feedback!',
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Erro na submissão',
                    text: result.erro,
                    confirmButtonColor: '#4f46e5'
                });
            }
        } catch (erro) {
            Swal.fire({
                icon: 'error',
                title: 'Falha de comunicação',
                text: 'Não foi possível contactar o servidor.',
                confirmButtonColor: '#4f46e5'
            });
        }
    });
}

let modoCriacaoAtivo = false;
const modalCriacao = document.getElementById('modal-criacao');
const formCreateSpot = document.getElementById('form-create-spot');

if (document.getElementById('btn-ativar-criacao')) {
    document.getElementById('btn-ativar-criacao').addEventListener('click', () => {
        if (!utilizadorLogado) {
            Swal.fire({
                icon: 'warning',
                title: 'Sessão Necessária',
                text: 'Precisas de iniciar sessão para adicionar locais.',
                confirmButtonColor: '#4f46e5'
            }).then(() => {
                window.location.href = 'login.php';
            });
            return;
        }

        modoCriacaoAtivo = true;
        document.getElementById('meuMapa').style.cursor = 'crosshair';
        
        Swal.fire({
            icon: 'info',
            title: 'Modo de Criação Ativo',
            text: 'Clica no local exato do mapa para marcar o espaço.',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4500
        });
    });
}

mapa.on('click', function(e) {
    if (!modoCriacaoAtivo) return; 
    
    modoCriacaoAtivo = false;
    document.getElementById('meuMapa').style.cursor = ''; 

    document.getElementById('create-lat').value = e.latlng.lat;
    document.getElementById('create-lng').value = e.latlng.lng;
    
    modalCriacao.classList.remove('hidden');
});

function fecharCriacao() {
    modalCriacao.classList.add('hidden');
    formCreateSpot.reset();
}

if (formCreateSpot) {
    formCreateSpot.addEventListener('submit', async function(e) {
        e.preventDefault(); 
        const dados = new FormData(this);

        try {
            const res = await fetch('api/create_spot.php', { method: 'POST', body: dados });
            const result = await res.json();

            if (result.sucesso) {
                fecharCriacao();
                carregarSpots(); 
                Swal.fire({
                    icon: 'success',
                    title: 'Local Adicionado!',
                    text: 'O espaço foi gravado com sucesso no mapa.',
                    timer: 2500,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Erro a guardar',
                    text: result.erro,
                    confirmButtonColor: '#4f46e5'
                });
            }
        } catch (erro) {
            Swal.fire({
                icon: 'error',
                title: 'Erro Crítico',
                text: 'Falha ao comunicar com o servidor.',
                confirmButtonColor: '#4f46e5'
            });
        }
    });
}

carregarSpots();