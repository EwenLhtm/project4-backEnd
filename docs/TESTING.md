# Plan de tests

Ce document décrit les tests automatisés du back-end et les vérifications à
effectuer avant une livraison.

## Prérequis

- PHP 8.2 ou supérieur ;
- les dépendances installées avec `composer install`.

PHPUnit utilise l'environnement `test`, défini dans `phpunit.dist.xml`. La
plupart des tests unitaires remplacent les dépendances externes par des mocks.
Le test des fixtures nécessite toutefois une base PostgreSQL de test ; il est
inclus dans la suite complète et dans `tests/Unit`.

## Installation de la base de test

1. Démarrer PostgreSQL (avec Docker Compose, si utilisé) :

   ```bash
   docker compose up -d database
   ```

2. Créer ou modifier `.env.test.local` à la racine et y définir `DATABASE_URL`
   pour votre PostgreSQL de test, par exemple :

   ```dotenv
   DATABASE_URL="postgresql://<utilisateur>:<mot_de_passe>@127.0.0.1:5432/<base>?serverVersion=16&charset=utf8"
   ```

   En environnement `test`, Doctrine ajoute automatiquement le suffixe
   `_test` au nom de base configuré (et le token de test éventuel). Par
   exemple, avec `app` comme nom de base, les tests utilisent `app_test`.
   Utilisez des identifiants adaptés à cette base et ne pointez jamais vers une
   base de développement ou de production : le test des fixtures vide les
   tables avant de charger les données.

3. Créer la base et appliquer les migrations :

   ```bash
   php bin/console --env=test doctrine:database:create
   php bin/console --env=test doctrine:migrations:migrate --no-interaction
   ```

4. Lancer les tests.

## Exécution

Depuis la racine du projet :

```bash
# Suite complète
php bin/phpunit

# Tests unitaires ou fonctionnels seulement
php bin/phpunit tests/Unit
php bin/phpunit tests/Functional

# Test des fixtures (requiert la base de test configurée ci-dessus)
php bin/phpunit tests/Unit/DataFixtures/AppFixturesTest.php

# Un test ciblé
php bin/phpunit tests/Unit/DTO/UploadRequestTest.php
```

Pour générer un rapport de couverture, installer/activer Xdebug ou PCOV puis
lancer :

```bash
php bin/phpunit --coverage-html coverage
```

## Plan de tests et critères d’acceptation

| Domaine | Vérifications attendues |
| --- | --- |
| Inscription et connexion | Les données invalides sont rejetées ; l’inscription exige un e-mail valide, un mot de passe conforme et sa confirmation. |
| Téléversement | Un fichier valide est accepté ; fichier manquant, extension interdite, expiration hors de 1 à 7 jours, mot de passe invalide et tags non conformes sont rejetés. |
| Fichiers et permissions | Le créateur peut gérer ses fichiers ; un autre utilisateur ne peut pas les supprimer ou les modifier. Les mots de passe de partage sont stockés sous forme hachée. |
| Expiration et stockage | Les fichiers expirés sont supprimés du stockage ; les tests du service S3 vérifient les opérations d’envoi, de téléchargement et de suppression. |
| API | Les requêtes d’inscription ou de connexion mal formées retournent les codes d’erreur attendus et une réponse exploitable. |

Une livraison est acceptable lorsque `php bin/phpunit` termine sans échec,
erreur, avertissement ni dépréciation, et que les critères applicables aux
fonctionnalités modifiées sont vérifiés.

## Tests d’intégration manuels

Les tests automatisés actuels ne valident pas l’ensemble du déploiement avec
SeaweedFS réel. Avant une mise en production, vérifier dans un environnement
de test configuré :

1. l’inscription, la connexion et l’accès à une route protégée avec un JWT ;
2. l’envoi, l’information, le téléchargement et la suppression d’un fichier ;
3. l’accès à un fichier avec et sans mot de passe, ainsi que son expiration ;
4. le refus des accès non autorisés et des requêtes invalides.
