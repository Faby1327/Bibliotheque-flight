curl -i http://localhost:8000/api/v1/commandes
curl -i http://localhost:8000/api/v1/commandes/1
curl -i http://localhost:8000/api/v1/commandes/99999     # 404 + JSON
curl -i http://localhost:8000/api/v1/inconnu             # 404 + JSON