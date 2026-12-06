from flask import Flask, request, jsonify
from flask_cors import CORS
import heapq
import math
import requests
import traceback

app = Flask(__name__)
CORS(app)


class Node:
    """Representa um ponto (nó) no grafo de Moscavide / Oriente para o algoritmo A*."""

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
    Constrói o grafo de Moscavide / Parque das Nações respeitando a Linha do Norte (comboio).
    As ligações entre o lado Oeste (Moscavide) e o lado Este (Parque das Nações)
    acontecem apenas nas passagens reais (ponte da Rua 1º de Maio a Norte e Gare do Oriente a Sul).
    Cada aresta tem: (no_vizinho, distancia_base_metros, lotacao_0_a_1).
    """
    nos = {
        # Lado Oeste da Linha do Norte (Moscavide / Quinta das Laranjeiras)
        "padaria_moscavide": Node("Padaria Portuguesa - Moscavide", (38.775841, -9.102812)),
        "biblioteca_moscavide": Node("Biblioteca Municipal de Moscavide", (38.774912, -9.101543)),
        "rotunda_moscavide_oeste": Node("Rua João Pinto Ribeiro (Moscavide Oeste)", (38.774895, -9.105301)),
        "cowork_norte": Node("Parque das Nações Norte Cowork", (38.772530, -9.099521)),
        "av_aquilino_oeste": Node("Av. Aquilino Ribeiro Machado (Oeste)", (38.768573, -9.103195)),
        # Passagem Sul (Gare do Oriente)
        "gare_oriente": Node("Gare do Oriente", (38.767801, -9.099121)),
        # Lado Este da Linha do Norte (Parque das Nações)
        "rotunda_dom_joao_norte": Node("Av. da Boa Esperança / Dom João II", (38.775084, -9.096813)),
        "av_dom_joao_meio": Node("Av. Dom João II (Via Principal)", (38.771511, -9.097416)),
        "alameda_oceanos_norte": Node("Alameda dos Oceanos (Norte)", (38.775000, -9.094206)),
        "alameda_oceanos_sul": Node("Alameda dos Oceanos (MEO Arena)", (38.770514, -9.094886)),
    }

    # Lotação da via principal (0.0 = livre, 1.0 = lotação máxima)
    # Por defeito começa alta (0.85) para demonstrar o A* a desviar para vias mais calmas.
    lot_principal = min(1.0, max(0.0, 0.85 + fator_lotacao_extra))

    arestas_definicao = [
        # Lado Oeste (Moscavide)
        ("padaria_moscavide", "biblioteca_moscavide", 0.1),
        ("padaria_moscavide", "rotunda_moscavide_oeste", 0.15),
        ("rotunda_moscavide_oeste", "biblioteca_moscavide", 0.15),
        ("biblioteca_moscavide", "cowork_norte", 0.15),
        ("rotunda_moscavide_oeste", "av_aquilino_oeste", 0.25),
        ("av_aquilino_oeste", "gare_oriente", 0.2),
        # Passagem Norte (sobre a linha do comboio: Rua 1º de Maio -> Av. Boa Esperança)
        ("biblioteca_moscavide", "rotunda_dom_joao_norte", 0.2),
        # Lado Este — Via Principal (Av. Dom João II, sujeita a lotação)
        ("rotunda_dom_joao_norte", "av_dom_joao_meio", lot_principal),
        ("av_dom_joao_meio", "gare_oriente", lot_principal),
        # Lado Este — Via Alternativa Calma (Alameda dos Oceanos)
        ("rotunda_dom_joao_norte", "alameda_oceanos_norte", 0.05),
        ("alameda_oceanos_norte", "alameda_oceanos_sul", 0.05),
        ("alameda_oceanos_sul", "gare_oriente", 0.1),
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
    """Encontra o nó do grafo mais próximo de uma coordenada (lat, lng) qualquer."""
    melhor_no = None
    menor_dist = float("inf")
    for no in grafo.keys():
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

        origem_coords = data.get('origem', [38.7678, -9.0991])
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

        # Waypoints escolhidos pelo A* (origem real -> nós A* -> destino real)
        waypoints = [{"lat": lat_origem, "lng": lng_origem}]
        for no in caminho_nos:
            if (no.position[0], no.position[1]) != (lat_origem, lng_origem) and (no.position[0], no.position[1]) != (lat_destino, lng_destino):
                waypoints.append({"lat": no.position[0], "lng": no.position[1]})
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
                        # Evitar repetições de 'arrive'/'depart' nos pontos intermédios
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
