curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"validated","total_ar":15000}'

curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=draft"