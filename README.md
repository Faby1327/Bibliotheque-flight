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

Les nouveaux comptes créés par inscription ont le rôle `membre`. L'administrateur
peut gérer les livres. Ces identifiants sont destinés au développement local :
changez le mot de passe avant tout déploiement.
Les utilisateurs connectés peuvent consulter leur profil et modifier leur nom
ou leur adresse e-mail depuis **Mon profil**. Le changement de mot de passe
demande l'ancien mot de passe et la confirmation du nouveau.
Depuis la connexion, **Mot de passe oublié ?** ouvre une demande de
réinitialisation. Pour l'instant, l'envoi est simulé : le lien est écrit dans
`storage/password-reset.log`, hors du dossier public.
Les nouvelles inscriptions doivent vérifier leur adresse avant d'accéder aux
pages protégées. Le lien est écrit dans `storage/email-verification.log` (aucun
courriel réel n'est envoyé), expire après 24 heures et peut être renvoyé au
maximum trois fois par adresse sur quinze minutes. Pour tester, ouvrez ce fichier
hors du dossier public et utilisez `verification_url`. Lors d'un changement
d'adresse depuis le profil, l'adresse actuelle reste active jusqu'à confirmation
de la nouvelle.
Dans l'espace administrateur, **Journal des actions** conserve les connexions
échouées, les retraits, restaurations et suppressions définitives de livres,
ainsi que les suppressions de lignes de commande. Il permet de filtrer par
action, utilisateur et date ; les mots de passe et les jetons n'y sont jamais
enregistrés. Dans **Corbeille**, l'administrateur peut restaurer un livre ou le
supprimer définitivement. La restauration ne concerne que le livre : les
commandes et leurs lignes restent inchangées afin de préserver leur historique.
La corbeille n'est jamais vidée automatiquement ; une suppression définitive
nécessite l'action explicite d'un administrateur.

## Commandes

Un membre peut cliquer sur **Commander** depuis le catalogue ou le détail d'un
livre, ajouter plusieurs livres et quantités, puis envoyer sa commande. Elle est
créée au statut `draft`. Les prix sont relus depuis la base au moment de l'envoi ;
le total en ariary est calculé par les déclencheurs SQLite. Le membre peut
consulter l'historique de ses commandes depuis **Mes commandes**.
La liste affiche les commandes principales ; chaque commande ouvre une page
séparée avec ses lignes détaillées. Tant qu'une commande est en brouillon, son
membre peut modifier ses lignes, en ajouter ou en retirer ; les lignes retirées
sont supprimées définitivement à l'enregistrement. Les prix du brouillon sont
actualisés depuis le catalogue lors de son enregistrement.
Chaque formulaire possède une clé unique. La session du membre mémorise les
commandes envoyées afin qu'une répétition du même formulaire pendant cette
session ne crée pas une deuxième commande. Cette protection ne s'applique pas
après l'expiration de la session ni depuis une autre session ou un autre appareil.
Le membre peut retirer une commande encore en `draft` ; son statut devient
`cancelled`. Dans **Gestion des commandes**, l'admin peut valider (`validated`)
ou refuser (`rejected`) les brouillons. Une commande qui a reçu une décision ne
peut plus être modifiée par ces actions.
Chaque commande conserve aussi un historique de ses statuts, avec l'ancien et le
nouveau statut, l'utilisateur et la date. La création enregistre le statut
initial `draft`; les changements suivants sont écrits dans la même transaction
que la mise à jour. Le détail de la commande affiche ces événements du plus
ancien au plus récent. Les transitions permises sont `draft` vers `validated`,
`rejected` ou `cancelled`, puis `validated` vers `delivered`. Les commandes
existantes ne disposent pas d'événements historiques antérieurs au déploiement.
La table d'historique est définie dans `database/schema.sql` et créée lors de
l'initialisation de la base.


## Base de données

La base SQLite locale se trouve dans `database/app.sqlite`. Le schéma de base
est défini dans `database/schema.sql`, les données de départ dans
`database/seed.sql`. Pour une base existante qui n'a pas encore le journal,
appliquez `database/migrate_audit_log.sql` une fois.
Pour une base existante, appliquez aussi une seule fois la migration de
vérification des adresses :

```bash
sqlite3 database/app.sqlite < database/migrate_email_verification.sql
```

Les comptes déjà présents devront vérifier leur adresse après cette migration.
Pour activer les événements de restauration et de suppression définitive sur
une base qui possède déjà le journal, appliquez une fois :

```bash
sqlite3 database/app.sqlite < database/migrate_audit_log_trash_actions.sql
```

La suppression d'un livre est logique : il est retiré du catalogue avec
`deleted_at`, tandis que ses lignes de commande et leurs informations
historiques sont conservées. La suppression définitive d'un livre dans la
corbeille met à `NULL` la référence optionnelle de ses lignes de commande ;
leurs titres et prix historiques restent conservés.
La limite est de trois demandes par adresse sur quinze minutes. Les jetons sont
stockés sous forme d'empreinte et expirent après une heure.

Pour consulter les tables depuis la racine du projet, si la CLI SQLite est installée :

```bash
sqlite3 database/app.sqlite
```
