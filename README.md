# Librairie Flight

Application web de gestion d'une librairie, développée en PHP avec Flight et SQLite.

## Prérequis

- PHP 8.0 ou supérieur
- Extensions PHP `PDO` et `pdo_sqlite`
- Composer

Pour vérifier que l'extension SQLite est activée :

```bash
php -m | grep -i sqlite
```

La commande doit afficher `pdo_sqlite`.

## Installation

Depuis la racine du projet :

```bash
composer install
```

## Initialiser la base de données

```bash
php database/init.php
```

La commande crée `database/app.sqlite` avec le schéma et les données de démonstration.
**Elle supprime et recrée la base si elle existe déjà : toutes les données locales
(comptes, livres et autres changements) seront perdues.** Ne la relancez pas pour
un simple démarrage si vous souhaitez conserver vos données.

## Lancer l'application

Depuis la racine du projet :

```bash
php -S 127.0.0.1:8000 -t public
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000). Arrêtez le serveur
avec `Ctrl+C`.

## Compte de démonstration

Après l'initialisation, le compte administrateur est :

- E-mail : `admin@gmail.com`
- Mot de passe : `12345678`

Ces identifiants sont réservés au développement local. Changez le mot de passe
avant tout déploiement.

## Fonctionnalités

- **Membres** : consulter le catalogue, passer et suivre des commandes, gérer
  leur profil et choisir la langue (français ou anglais).
- **Administrateur** : gérer les livres, le stock et les commandes, consulter
  le tableau de bord, le journal des actions et la corbeille.
- Les alertes de stock bas et de commandes en attente sont réglables dans le
  profil administrateur. Les livres supprimés peuvent être restaurés ou effacés
  définitivement.
- La vérification d'adresse e-mail et la réinitialisation du mot de passe
  utilisent des liens simulés, enregistrés dans `storage/email-verification.log`
  et `storage/password-reset.log`. Aucun courriel réel n'est envoyé.

## Commandes

Un membre peut commander plusieurs livres, suivre ses commandes et modifier ou
annuler un brouillon. L'administrateur peut valider ou refuser les commandes.
Le stock est vérifié lors de la validation et les changements de statut sont
conservés dans l'historique.

## Base de données

La base SQLite se trouve dans `database/app.sqlite`. Le schéma et les données de
démonstration sont dans `database/schema.sql` et `database/seed.sql`.

## Nettoyage automatique de la corbeille

Pour supprimer automatiquement les livres conservés plus de 30 jours dans la
corbeille, configurez une tâche planifiée avec cette commande :

```cron
0 2 * * * cd /chemin/absolu/vers/Bibliotheque-flight && TRASH_RETENTION_MINUTES=43200 /usr/bin/php scripts/purge-corbeille.php >> storage/trash-purge.log 2>&1
```

Remplacez le chemin du projet et celui de PHP par les chemins absolus de votre
machine. Les suppressions sont définitives ; la tâche doit rester active pour
que le nettoyage continue.

Pour ouvrir la base avec la CLI SQLite :

```bash
sqlite3 database/app.sqlite
```

La maquette et la charte graphique sont disponibles dans `docs/maquette.html` et
`docs/charte-graphique.md`.
