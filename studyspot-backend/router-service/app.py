from flask import Flask, request, jsonify
from flask_cors import CORS
import requests
import traceback

app = Flask(__name__)
CORS(app)

@app.route('/api/calculate-route', methods=['POST', 'GET'])
def calculate_route():
    try:
        data = request.get_json(silent=True) or {}
        
        origem_coords = data.get('origem', [38.7523, -9.2882])
        destino_coords = data.get('destino', [38.7749, -9.1015])

        lat_origem, lng_origem = float(origem_coords[0]), float(origem_coords[1])
        lat_destino, lng_destino = float(destino_coords[0]), float(destino_coords[1])

        url = f"http://router.project-osrm.org/route/v1/foot/{lng_origem},{lat_origem};{lng_destino},{lat_destino}?overview=full&geometries=geojson"
        
        resposta = requests.get(url, timeout=10)
        dados = resposta.json()

        if "routes" in dados and len(dados["routes"]) > 0:
            coordenadas_brutas = dados["routes"][0]["geometry"]["coordinates"]
            
            caminho = [{"lat": p[1], "lng": p[0]} for p in coordenadas_brutas]
            custo = dados["routes"][0]["distance"]

            return jsonify({
                "sucesso": True, 
                "caminho": caminho, 
                "custo": custo
            })
            
        return jsonify({"sucesso": False, "erro": "Rota não encontrada pelo OSRM"})
    except Exception as e:
        erro_detalhado = traceback.format_exc()
        print(erro_detalhado)
        return jsonify({"sucesso": False, "erro": str(e), "detalhes": erro_detalhado}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000)