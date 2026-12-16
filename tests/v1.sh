curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":15000}'

curl -i http://localhost:8000/api/v1/commandes
curl -i http://localhost:8000/api/v1/commandes/1

curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"statut":"validated","total_ar":18000}'

curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
curl -i http://localhost:8000/api/v1/commandes/99999     # 404 + JSON
curl -i http://localhost:8000/api/v1/inconnu             # 404 + JSON
