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

## Exemples de requête et réponse — v1

Les réponses ci-dessous illustrent le corps JSON; les réponses v1 incluent
aussi les en-têtes de dépréciation listés plus bas. Les IDs sont des exemples :
remplacez-les par des IDs présents dans votre base. La création suppose que le
membre `1` existe. Les colonnes de la base sont `membre_id`, `statut`,
`total_ar` et `created_at`; les champs pédagogiques `client`, `montant` et
`date_cmd` ne font pas partie du schéma.

### Lister les commandes — `GET /api/v1/commandes`

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```http
HTTP/1.1 200 OK
```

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

Si aucune commande n'existe, le corps est `[]`.

### Lire une commande — `GET /api/v1/commandes/{id}`

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

```http
HTTP/1.1 200 OK
```

```json
{
  "id": 1,
  "membre_id": 2,
  "statut": "validated",
  "total_ar": 15000,
  "created_at": "2026-12-15 07:00:00"
}
```

### Créer une commande — `POST /api/v1/commandes`

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":15000}'
```

```http
HTTP/1.1 201 Created
Location: /api/v1/commandes/5
Content-Type: application/json

{"id":5}
```

L'ID et le chemin `Location` sont attribués par la base et peuvent différer.

### Modifier une commande — `PUT /api/v1/commandes/{id}`

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"statut":"validated","total_ar":18000}'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"id":1}
```

### Supprimer une commande — `DELETE /api/v1/commandes/{id}`

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```

```http
HTTP/1.1 204 No Content
```

La réponse n'a pas de corps. Une commande inexistante renvoie `404` :

```bash
curl -i http://localhost:8000/api/v1/commandes/99999
```

```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}
```

Les chemins inconnus sous `/api` renvoient également `404` en JSON.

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

**Calendrier :** dépréciation annoncée le 17 décembre 2026; retrait prévu le
30 juin 2027 à 23:59:59 GMT (`Sunset`).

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

### Exemples de requête et réponse — v2

### Lister avec pagination et filtre — `GET /api/v2/commandes`

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=draft"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
```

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

### Lire une commande — `GET /api/v2/commandes/{id}`

```bash
curl -i http://localhost:8000/api/v2/commandes/1
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
```

```json
{
  "id": 1,
  "membre_id": 1,
  "montant": {"valeur": 15000, "devise": "MGA"},
  "statut": "draft",
  "date_commande": "2026-12-15 07:00:00"
}
```

### Créer une commande — `POST /api/v2/commandes`

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"draft","total_ar":15000}'
```

```http
HTTP/1.1 201 Created
Location: /api/v2/commandes/5
Content-Type: application/json

{"id":5}
```

La requête utilise les champs d'entrée réels de l'application; la v2 transforme
le format de présentation des réponses.

### Modifier une commande — `PUT /api/v2/commandes/{id}`

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"statut":"validated","total_ar":18000}'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"id":1}
```

### Supprimer une commande — `DELETE /api/v2/commandes/{id}`

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/1
```

```http
HTTP/1.1 204 No Content
```

La réponse n'a pas de corps. En v2, les erreurs utilisent un objet structuré;
une validation invalide renvoie par exemple :

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"membre_id":1,"statut":"invalide","total_ar":15000}'
```

```http
HTTP/1.1 400 Bad Request
Content-Type: application/json
```

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données envoyées sont invalides.",
    "champs": {"statut": "Le statut est invalide."}
  }
}
```

Une ressource inexistante renvoie `404` avec le même format structuré :

```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Commande introuvable",
    "champs": {}
  }
}
```

## Différences entre v1 et v2

| Changement | v1 | v2 |
|---|---|---|
| Enveloppe de la liste | Tableau JSON direct : `[ ... ]` | Objet avec `data` et `meta` |
| Champ date | `created_at` | `date_commande` |
| Montant | Entier `total_ar` | Objet `montant` avec `valeur` et `devise: "MGA"` |
| Pagination | Aucune | Paramètres `page` et `limite`, métadonnées incluses |
| Filtre | Aucun | Paramètre facultatif `statut` |
| Erreurs | `{ "erreur": "message" }` | `{ "erreur": { "code": "...", "message": "...", "champs": { ... } } }` |

Le nom `client` de l'exemple du sujet est représenté par `membre_id` dans
l'application réelle; la base ne stocke pas un champ `client`.

## Conseil de migration

1. Changez les URL `/api/v1` en `/api/v2`.
2. Adaptez la lecture des listes à l'enveloppe `data` et `meta`.
3. Lisez le montant dans `montant.valeur` et sa devise dans `montant.devise`.
4. Remplacez `created_at` par `date_commande`.
5. Traitez les erreurs via `erreur.code`, `erreur.message` et `erreur.champs`.

Un exemple de script de vérification est disponible dans
[`tests/v2.sh`](../tests/v2.sh).
