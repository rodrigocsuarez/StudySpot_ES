from flask import Flask, request, jsonify
from flask_cors import CORS
import heapq
import math
import requests
import traceback

app = Flask(__name__)
CORS(app)

# A Linha do Norte (comboio) divide Moscavide (Oeste) do Parque das Nações (Este)
LINHA_COMBOIO_LNG = -9.0987


class Node:
    """Representa um cruzamento pedonal no grafo para o algoritmo A*."""

    def __init__(self, name, position):
        self.name = name
        self.position = position  # (lat, lng)
        self.g = float("inf")     # Custo acumulado desde a origem
        self.h = 0.0              # Heurística (distância em linha reta até ao destino)
        self.f = float("inf")     # Custo total estimado: f(n) = g(n) + h(n)
        self.parent = None

    def __lt__(self, other):
        return self.f < other.f


def calcular_heuristica(pos1, pos2):
    """Calcula a distância euclidiana aproximada em metros entre duas coordenadas."""
    distancia = math.sqrt((pos1[0] - pos2[0]) ** 2 + (pos1[1] - pos2[1]) ** 2)
    return distancia * 111000.0


def traduzir_manobra(maneuver, nome_rua):
    """Traduz uma manobra do OSRM para uma indicação simples em português."""
    tipo = maneuver.get("type", "")
    mod = maneuver.get("modifier", "")
    rua = f" para {nome_rua}" if nome_rua else ""
    na_rua = f" na {nome_rua}" if nome_rua else ""

    if tipo == "depart":
        return f"🚶 Partir{na_rua or ' pelo percurso indicado'}"
    if tipo == "arrive":
        return "🏁 Chegou ao StudySpot de destino!"
    if tipo in ("roundabout", "rotary"):
        return f"🔄 Entrar na rotunda e seguir{rua}"
    if mod == "left":
        return f"⬅️ Virar à esquerda{rua}"
    if mod == "slight left":
        return f"↖️ Manter-se à esquerda{rua}"
    if mod == "sharp left":
        return f"↙️ Virar acentuadamente à esquerda{rua}"
    if mod == "right":
        return f"➡️ Virar à direita{rua}"
    if mod == "slight right":
        return f"↗️ Manter-se à direita{rua}"
    if mod == "sharp right":
        return f"↘️ Virar acentuadamente à direita{rua}"
    if mod == "uturn":
        return f"↩️ Inverter a marcha{rua}"
    return f"⬆️ Continuar em frente{na_rua}"


def criar_grafo(fator_lotacao_extra=0.0):
    """
    Constrói o grafo de cruzamentos pedonais de Moscavide e Parque das Nações,
    respeitando a Linha do Norte (comboio). Nenhum StudySpot é nó de passagem:
    os nós são apenas cruzamentos reais de ruas/avenidas.
    Cada aresta tem: (no_vizinho, distancia_base_metros, lotacao_0_a_1).
    """
    nos = {
        # Lado Oeste da Linha do Norte (Moscavide / Bairro Oriente)
        "av_moscavide_norte": Node("Av. de Moscavide (Norte)", (38.778466, -9.102979)),
        "rua_1_maio_centro": Node("Cruzamento Rua 1º de Maio / Av. Moscavide", (38.775104, -9.101800)),
        "rua_joao_pinto_ribeiro": Node("Rua João Pinto Ribeiro (Moscavide Oeste)", (38.774895, -9.105301)),
        "bairro_oriente": Node("Bairro Oriente (Rua Carlos Daniel)", (38.771452, -9.102968)),
        "estrada_moscavide": Node("Estrada de Moscavide (Quinta das Laranjeiras)", (38.772548, -9.099705)),
        "av_aquilino_oriente": Node("Av. Aquilino Ribeiro Machado (Oriente Oeste)", (38.768569, -9.102500)),
        # Lado Este da Linha do Norte (Parque das Nações)
        "av_boa_esperanca": Node("Av. da Boa Esperança (Ponte Moscavide)", (38.775084, -9.096813)),
        "av_dom_joao_meio": Node("Av. Dom João II (Via Principal)", (38.771511, -9.097416)),
        "gare_oriente_este": Node("Gare do Oriente (Av. Dom João II Sul)", (38.768522, -9.097540)),
        "alameda_oceanos_norte": Node("Alameda dos Oceanos (Norte)", (38.775000, -9.094206)),
        "alameda_oceanos_sul": Node("Alameda dos Oceanos (MEO Arena)", (38.770514, -9.094886)),
    }

    # Lotação nas artérias principais (0.0 = livre, 1.0 = lotação máxima)
    lot_principal = min(1.0, max(0.0, 0.85 + fator_lotacao_extra))

    arestas_definicao = [
        # Lado Oeste (Moscavide / Bairro Oriente)
        ("av_moscavide_norte", "rua_1_maio_centro", 0.2),
        ("av_moscavide_norte", "rua_joao_pinto_ribeiro", 0.1),
        ("rua_joao_pinto_ribeiro", "rua_1_maio_centro", 0.15),
        ("rua_1_maio_centro", "estrada_moscavide", 0.15),
        ("estrada_moscavide", "av_aquilino_oriente", 0.2),
        ("rua_joao_pinto_ribeiro", "bairro_oriente", 0.1),
        ("bairro_oriente", "av_aquilino_oriente", 0.1),
        ("bairro_oriente", "estrada_moscavide", 0.1),
        # Passagens reais sobre/sob a Linha do Norte (Oeste <-> Este)
        ("rua_1_maio_centro", "av_boa_esperanca", 0.2),
        ("av_aquilino_oriente", "gare_oriente_este", 0.2),
        # Lado Este — Via Principal (Av. Dom João II, sujeita a lotação)
        ("av_boa_esperanca", "av_dom_joao_meio", lot_principal),
        ("av_dom_joao_meio", "gare_oriente_este", lot_principal),
        # Lado Este — Via Alternativa Calma (Alameda dos Oceanos)
        ("av_boa_esperanca", "alameda_oceanos_norte", 0.05),
        ("alameda_oceanos_norte", "alameda_oceanos_sul", 0.05),
        ("alameda_oceanos_sul", "gare_oriente_este", 0.1),
    ]

    grafo = {no: [] for no in nos.values()}
    for id_a, id_b, lotacao in arestas_definicao:
        no_a = nos[id_a]
        no_b = nos[id_b]
        distancia_base = calcular_heuristica(no_a.position, no_b.position)
        grafo[no_a].append((no_b, distancia_base, lotacao))
        grafo[no_b].append((no_a, distancia_base, lotacao))

    return grafo


def encontrar_no_mais_proximo(coords, grafo):
    """
    Encontra o cruzamento mais próximo do mesmo lado da Linha do Norte (comboio),
    evitando associar um spot de Moscavide a uma avenida do Parque das Nações.
    """
    lado_oeste = coords[1] < LINHA_COMBOIO_LNG
    candidatos = [
        no for no in grafo.keys()
        if (no.position[1] < LINHA_COMBOIO_LNG) == lado_oeste
    ] or list(grafo.keys())

    melhor_no = None
    menor_dist = float("inf")
    for no in candidatos:
        d = calcular_heuristica(coords, no.position)
        if d < menor_dist:
            menor_dist = d
            melhor_no = no
    return melhor_no, menor_dist


def executar_a_star(origem, destino, grafo):
    """
    Executa o algoritmo A* sobre o grafo ponderado.
    Custo de cada aresta: peso_aresta = distancia_base * (1.0 + lotacao).
    """
    open_set = []
    origem.g = 0.0
    origem.h = calcular_heuristica(origem.position, destino.position)
    origem.f = origem.g + origem.h

    counter = 0
    heapq.heappush(open_set, (origem.f, counter, origem))
    closed_set = set()

    while open_set:
        _, _, current = heapq.heappop(open_set)

        if current.name in closed_set:
            continue

        if current.name == destino.name:
            caminho_nos = []
            custo_total = current.g
            while current:
                caminho_nos.append(current)
                current = current.parent
            return caminho_nos[::-1], custo_total

        closed_set.add(current.name)

        for neighbor, distancia_base, lotacao in grafo.get(current, []):
            if neighbor.name in closed_set:
                continue

            peso_aresta = distancia_base * (1.0 + lotacao)
            tentative_g = current.g + peso_aresta

            if tentative_g < neighbor.g:
                neighbor.parent = current
                neighbor.g = tentative_g
                neighbor.h = calcular_heuristica(neighbor.position, destino.position)
                neighbor.f = neighbor.g + neighbor.h
                counter += 1
                heapq.heappush(open_set, (neighbor.f, counter, neighbor))

    return None, float("inf")


@app.route('/api/calculate-route', methods=['POST', 'GET'])
def calculate_route():
    try:
        data = request.get_json(silent=True) or {}

        origem_coords = data.get('origem', [38.768569, -9.102500])
        destino_coords = data.get('destino', [38.774912, -9.101543])
        fator_lotacao_extra = float(data.get('lotacao_extra', 0.0))

        lat_origem, lng_origem = float(origem_coords[0]), float(origem_coords[1])
        lat_destino, lng_destino = float(destino_coords[0]), float(destino_coords[1])

        ponto_origem = (lat_origem, lng_origem)
        ponto_destino = (lat_destino, lng_destino)

        grafo = criar_grafo(fator_lotacao_extra=fator_lotacao_extra)
        no_origem, dist_ate_origem = encontrar_no_mais_proximo(ponto_origem, grafo)
        no_destino, dist_ate_destino = encontrar_no_mais_proximo(ponto_destino, grafo)

        caminho_nos, custo_grafo = executar_a_star(no_origem, no_destino, grafo)

        if not caminho_nos:
            return jsonify({"sucesso": False, "erro": "Rota não encontrada pelo algoritmo A*"}), 404

        # Construir waypoints com regra anti-recuo:
        # - Trajetos muito curtos (< 400 m) do mesmo lado da linha vão diretos.
        # - Nos restantes, só inclui cruzamentos que aproximam efetivamente do destino.
        dist_direta = calcular_heuristica(ponto_origem, ponto_destino)
        mesmo_lado = (lng_origem < LINHA_COMBOIO_LNG) == (lng_destino < LINHA_COMBOIO_LNG)

        waypoints = [{"lat": lat_origem, "lng": lng_origem}]
        if not (mesmo_lado and dist_direta < 400.0):
            dist_restante = dist_direta
            for no in caminho_nos:
                d_orig = calcular_heuristica(no.position, ponto_origem)
                d_dest = calcular_heuristica(no.position, ponto_destino)
                if d_orig > 100.0 and d_dest > 100.0 and d_dest < dist_restante:
                    waypoints.append({"lat": no.position[0], "lng": no.position[1]})
                    dist_restante = d_dest
        waypoints.append({"lat": lat_destino, "lng": lng_destino})

        # Projetar os waypoints do A* nos passeios/ruas pedonais reais (servidor OSRM pedonal)
        caminho = waypoints
        passos = []
        geometria_osrm = False
        try:
            coords_str = ";".join(f"{p['lng']},{p['lat']}" for p in waypoints)
            osrm_url = f"https://routing.openstreetmap.de/routed-foot/route/v1/foot/{coords_str}?overview=full&geometries=geojson&steps=true"
            resp = requests.get(osrm_url, timeout=8)
            dados_osrm = resp.json()
            if "routes" in dados_osrm and len(dados_osrm["routes"]) > 0:
                rota_osrm = dados_osrm["routes"][0]
                coords_ruas = rota_osrm["geometry"]["coordinates"]
                caminho = [{"lat": p[1], "lng": p[0]} for p in coords_ruas]
                geometria_osrm = True

                legs = rota_osrm.get("legs", [])
                for leg_idx, leg in enumerate(legs):
                    for step in leg.get("steps", []):
                        man = step.get("maneuver", {})
                        tipo = man.get("type", "")
                        if tipo == "arrive" and leg_idx < len(legs) - 1:
                            continue
                        if tipo == "depart" and leg_idx > 0:
                            continue
                        loc = man.get("location", [lng_origem, lat_origem])
                        passos.append({
                            "instrucao": traduzir_manobra(man, step.get("name", "")),
                            "distancia_m": round(step.get("distance", 0)),
                            "lat": loc[1],
                            "lng": loc[0],
                        })
        except Exception as osrm_err:
            print(f"Aviso OSRM pedonal (a usar waypoints diretos do A*): {osrm_err}")

        # Fallback de passos caso o OSRM não devolva steps
        if not passos:
            for i, no in enumerate(caminho_nos):
                prefixo = "🚶 Partir de" if i == 0 else ("🏁 Chegar a" if i == len(caminho_nos) - 1 else "⬆️ Seguir para")
                passos.append({
                    "instrucao": f"{prefixo} {no.name}",
                    "distancia_m": 0,
                    "lat": no.position[0],
                    "lng": no.position[1],
                })

        # Distância física total percorrida no grafo A*
        distancia_fisica = dist_ate_origem + dist_ate_destino
        for i in range(len(caminho_nos) - 1):
            distancia_fisica += calcular_heuristica(
                caminho_nos[i].position, caminho_nos[i + 1].position
            )

        custo_total = custo_grafo + dist_ate_origem + dist_ate_destino

        return jsonify({
            "sucesso": True,
            "caminho": caminho,
            "custo": round(custo_total, 2),
            "distancia_metros": round(distancia_fisica, 2),
            "nos_rota": [no.name for no in caminho_nos],
            "passos": passos,
            "geometria_osrm": geometria_osrm,
        })

    except Exception as e:
        erro_detalhado = traceback.format_exc()
        print(erro_detalhado)
        return jsonify({"sucesso": False, "erro": str(e), "detalhes": erro_detalhado}), 500


if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000)
