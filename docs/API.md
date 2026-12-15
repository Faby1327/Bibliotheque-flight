# API REST — v1

La v1 expose les commandes au format JSON et utilise le même modèle SQLite que
les pages du site.

## Routes disponibles

| Méthode | Route | Description | Réponses |
|---|---|---|---|
| `GET` | `/api/v1/commandes` | Liste les commandes sans authentification. | `200` |
| `GET` | `/api/v1/commandes/{id}` | Lit le résumé public d'une commande, sans authentification. | `200`, `404` |

Les deux routes publiques renvoient uniquement l'identifiant de commande,
l'identifiant du membre, le statut, le total et la date. Elles n'exposent pas
les lignes de commande, les coordonnées du membre ni l'historique détaillé.

## Exemples

La liste est accessible sans cookie :

```bash
curl -i http://localhost:8000/api/v1/commandes
```

Une commande précise est également accessible directement :

```bash
curl -i http://localhost:8000/api/v1/commandes/1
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

Une commande inexistante renvoie `404` avec un objet JSON :

```json
{ "erreur": "Commande introuvable" }
```

Les chemins inconnus sous `/api` renvoient `404` en JSON.
