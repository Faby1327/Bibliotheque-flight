# API REST — v1

La v1 expose les commandes au format JSON et utilise le même modèle SQLite que
les pages du site.

## Routes disponibles

| Méthode | Route | Description | Réponses |
|---|---|---|---|
| `GET` | `/api/v1/commandes` | Liste les commandes sans authentification. | `200` |
| `GET` | `/api/v1/commandes/{id}` | Lit une commande accessible au compte connecté. | `200`, `401`, `403`, `404` |

La liste publique contient uniquement l'identifiant de commande, l'identifiant
du membre, le statut, le total et la date. La lecture détaillée reste réservée
aux comptes connectés : elle peut contenir des informations supplémentaires.

## Exemples

La liste est accessible sans cookie :

```bash
curl -i http://localhost:8000/api/v1/commandes
```

La lecture détaillée nécessite le cookie de session du navigateur connecté :

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/commandes/1
```

Exemple de liste :

```json
[
  {
    "id": 1,
    "membre_id": 2,
    "statut": "validated",
    "total_ar": 15000,
    "created_at": "2026-12-15 07:00:00"
  }
]
```

La réponse est une liste JSON sans enveloppe supplémentaire.

## Erreurs

Les erreurs des routes protégées utilisent un objet JSON avec un message :

```json
{ "erreur": "Authentification requise" }
```

Les chemins inconnus sous `/api` renvoient `404` en JSON.
