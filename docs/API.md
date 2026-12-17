# API REST — v1

La v1 expose les commandes au format JSON et utilise le même modèle SQLite que
les pages du site.

## Routes disponibles

| Méthode | Route | Description | Réponses |
|---|---|---|---|
| `GET` | `/api/v1/commandes` | Liste les commandes. | `200` |
| `GET` | `/api/v1/commandes/{id}` | Lit une commande. | `200`, `404` |
| `POST` | `/api/v1/commandes` | Crée une commande. | `201`, `400` |
| `PUT` | `/api/v1/commandes/{id}` | Modifie `statut` et/ou `total_ar`. | `200`, `400`, `404` |
| `DELETE` | `/api/v1/commandes/{id}` | Supprime une commande. | `204`, `404` |

L'API utilise les colonnes existantes de `commandes` : `membre_id`, `statut`,
`total_ar` et `created_at`. À la création, `membre_id` est obligatoire,
`statut` vaut `draft` par défaut et `total_ar` vaut `0` par défaut. La date est
générée par la base. Les statuts acceptés sont `draft`, `validated`,
`delivered`, `cancelled` et `rejected`. `total_ar` doit être un entier positif
ou nul.

## Exemples

La liste est accessible sans cookie :

```bash
curl -i http://localhost:8000/api/v1/commandes
```

Une commande précise est également accessible directement :

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

Les exemples suivants supposent que le membre `1` existe. Remplacez les IDs
par ceux de votre base. La création renvoie `201` et l'en-tête `Location`.

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":15000}'

curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"statut":"validated","total_ar":18000}'

curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```

La réponse `PUT` renvoie `200`. La suppression réussie renvoie `204` sans
corps. Les champs `client`, `montant` et `date_cmd` ne font pas partie du
schéma : utilisez `membre_id`, `total_ar` et la date `created_at` générée.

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

### Dépréciation de la v1

La v1 reste disponible pendant la période de migration. Toutes les requêtes sous
`/api/v1` reçoivent les en-têtes `Deprecation`, `Sunset` et `Link` :

```http
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

Ces en-têtes annoncent le retrait prévu; ils ne changent pas le corps JSON ni
les codes de statut existants de la v1. La v2 n'est pas marquée comme dépréciée.

## API v2

La v2 conserve la ressource et les règles de validation de la v1, tout en
présentant les données avec un format versionné. Elle utilise toujours les
colonnes existantes : `membre_id`, `total_ar`, `statut` et `created_at`.

| Méthode | Route | Description | Réponses |
|---|---|---|---|
| `GET` | `/api/v2/commandes?page=1&limite=10&statut=draft` | Liste paginée, avec filtre facultatif par statut. | `200`, `400` |
| `GET` | `/api/v2/commandes/{id}` | Lit une commande. | `200`, `404` |
| `POST` | `/api/v2/commandes` | Crée une commande. | `201`, `400` |
| `PUT` | `/api/v2/commandes/{id}` | Modifie `statut` et/ou `total_ar`. | `200`, `400`, `404` |
| `DELETE` | `/api/v2/commandes/{id}` | Supprime une commande. | `204`, `404` |

Une commande en v2 utilise `montant: {"valeur": ..., "devise": "MGA"}` et
`date_commande` à la place des champs `total_ar` et `created_at` de la v1.
`membre_id` reste l'identifiant du membre associé : le schéma de l'application
ne contient pas de champ `client`.

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=draft"
curl -i http://localhost:8000/api/v2/commandes/1
```

La liste est enveloppée dans `data` et `meta` :

```json
{
  "data": [
    {
      "id": 1,
      "membre_id": 1,
      "montant": {"valeur": 15000, "devise": "MGA"},
      "statut": "draft",
      "date_commande": "2026-12-15 07:00:00"
    }
  ],
  "meta": {"page": 1, "limite": 5, "total": 1}
}
```

Les erreurs v2 utilisent un objet structuré, avec le détail des champs quand
il s'agit d'une validation :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données envoyées sont invalides.",
    "champs": {"statut": "Le statut est invalide."}
  }
}
```

Un exemple de script de vérification est disponible dans
[`tests/v2.sh`](../tests/v2.sh).
