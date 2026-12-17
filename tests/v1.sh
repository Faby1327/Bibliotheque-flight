# Réinitialise les commandes avant les tests : les données existantes sont supprimées.
sqlite3 "$(dirname "$0")/../database/app.sqlite" <<'SQL'
PRAGMA foreign_keys = ON;
DELETE FROM historique_statuts_commandes;
DELETE FROM commande_lignes;
DELETE FROM commandes;
DELETE FROM sqlite_sequence WHERE name = 'commandes';
SQL

curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":15000}'

curl -i http://localhost:8000/api/v1/commandes

curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"statut":"validated","total_ar":18000}'

curl -i http://localhost:8000/api/v1/commandes/1


curl -i -X DELETE http://localhost:8000/api/v1/commandes/1

curl -i http://localhost:8000/api/v1/commandes/1

curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":15000}'

curl -i http://localhost:8000/api/v1/commandes/99999     # 404 + JSON
curl -i http://localhost:8000/api/v1/inconnu             # 404 + JSON



# Test validation POST : le membre 1 existe, mais le statut est invalide.
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"invalide","total_ar":15000}'

# Test validation POST : le total doit etre positif ou nul.
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":-1}'

# Test validation PUT : le statut est invalide.
curl -i -X PUT http://localhost:8000/api/v1/commandes/2 \
  -H "Content-Type: application/json" \
  -d '{"statut":"invalide"}'

# Test validation PUT : le total doit etre positif ou nul.
curl -i -X PUT http://localhost:8000/api/v1/commandes/2 \
  -H "Content-Type: application/json" \
  -d '{"total_ar":-1}'
