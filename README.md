m# Project 4 - API de gestion de fichiers

API REST développée avec Symfony 7.4 et PHP 8.2. Elle permet de créer un
compte, de s'authentifier avec un token JWT, puis d'envoyer, consulter,
télécharger et supprimer des fichiers stockés dans un service compatible S3
(SeaweedFS).

## Prérequis

- PHP >= 8.2
- Composer
- Docker et Docker Compose
- Une instance SeaweedFS exposant une API S3

Le fichier `compose.yaml` fournit PostgreSQL. Il ne démarre pas SeaweedFS ni
le serveur HTTP Symfony.

## Installation

```bash
composer install
copy .env .env.local
php bin/console lexik:jwt:generate-keypair
```

Sous Linux/macOS, utilisez `cp .env .env.local` à la place de `copy`.

Configurez ensuite les variables suivantes dans `.env.local` ou dans les
variables d'environnement du serveur :

```dotenv
APP_ENV=dev
APP_SECRET=change-me

DATABASE_URL="postgresql://app:change-me@127.0.0.1:5432/app?serverVersion=16&charset=utf8"

S3_ENDPOINT="http://localhost:8333"
S3_REGION="us-east-1"
S3_BUCKET="fichiers"
S3_ACCESS_KEY="your-access-key"
S3_SECRET_KEY="your-secret-key"

JWT_SECRET_KEY="%kernel.project_dir%/config/jwt/private.pem"
JWT_PUBLIC_KEY="%kernel.project_dir%/config/jwt/public.pem"
JWT_PASSPHRASE="your-jwt-passphrase"
```

Ne commitez jamais les clés S3, la passphrase JWT ou les autres secrets.

## Démarrage

Démarrer PostgreSQL :

```bash
docker compose up -d database
```

Créer ou mettre à jour le schéma :

```bash
php bin/console doctrine:migrations:migrate
```

Lancer l'API avec le serveur Symfony CLI :

```bash
symfony server:start
```

L'API est alors accessible à l'adresse `http://127.0.0.1:8000` (ou à
l'adresse affichée par Symfony CLI).

Pour afficher les routes disponibles :

```bash
php bin/console debug:router
```

## Authentification

Les routes protégées utilisent un token JWT transmis dans l'en-tête :

```http
Authorization: Bearer <token>
```

### Créer un compte

```http
POST /api/register
Content-Type: application/json
```

```json
{
  "email": "user@example.com",
  "password": "un-mot-de-passe"
}
```

### Se connecter

```http
POST /api/login
Content-Type: application/json
```

```json
{
  "email": "user@example.com",
  "password": "un-mot-de-passe"
}
```

La réponse contient un token JWT valable 3600 secondes.

## Endpoints

Le contrat détaillé frontend/backend (formats des requêtes et réponses,
authentification, validations et erreurs) se trouve dans
[docs/API.md](docs/API.md). La documentation OpenAPI générée est également
disponible sur `/api/doc` et `/api/doc.json`.

| Méthode | Route | Description |
| --- | --- | --- |
| `POST` | `/api/register` | Créer un compte |
| `POST` | `/api/login` | Obtenir un token JWT |
| `POST` | `/api/upload` | Envoyer un fichier (JWT requis) |
| `POST` | `/api/upload_anonymous` | Envoyer un fichier sans compte |
| `GET` | `/api/info/{token}` | Consulter les informations d'un fichier |
| `POST` | `/api/download/{token}` | Télécharger un fichier |
| `GET` | `/api/history` | Lister les fichiers du compte (JWT requis) |
| `DELETE` | `/api/delete/{id}` | Supprimer un fichier (JWT requis) |

### Envoyer un fichier

La requête est `multipart/form-data` :

- `file` : fichier à envoyer (obligatoire, taille maximale de 1 Go) ;
- `expiration_time` : durée en jours de 1 à 7 (7 par défaut) ;
- `password` : mot de passe facultatif, au moins 6 caractères ;
- `tags[]` : tags facultatifs.

```bash
curl -X POST http://127.0.0.1:8000/api/upload ^
  -H "Authorization: Bearer <token>" ^
  -F "file=@document.pdf" ^
  -F "expiration_time=7" ^
  -F "password=secret123"
```

Les extensions exécutables et les scripts dangereux sont refusés. Le champ
`url_token` renvoyé par l'API est le token à utiliser pour les routes
`/info/{token}` et `/download/{token}`.

### Télécharger un fichier protégé

Lorsqu'un mot de passe a été défini à l'envoi, il doit être fourni dans le
corps de la requête POST sous le champ `password`.

## Stockage et base de données

- PostgreSQL conserve les utilisateurs, les métadonnées des fichiers et les
  tags.
- SeaweedFS, via son interface S3, conserve le contenu binaire des fichiers.
- Les fichiers expirent au bout de 7 jours par défaut. L'historique inclut
  les fichiers expirés ; l'API de téléchargement refuse leur accès.

## Structure du projet

```text
src/
├── Controller/   Routes HTTP de l'API
├── Entity/       Entités Doctrine
├── Repository/   Accès aux données
└── Service/      Logique métier et client S3
config/           Configuration Symfony, Doctrine, JWT et services
migrations/       Migrations Doctrine
public/           Point d'entrée HTTP
```

## Tests et qualité

Quand une suite de tests est présente, elle peut être lancée avec :

```bash
php bin/phpunit
```

Pour générer un rapport de couverture, activez Xdebug ou PCOV dans PHP puis
exécutez :

```bash
php bin/phpunit --coverage-html coverage
```

Vérifier la configuration et les routes avec :

```bash
php bin/console lint:yaml config
php bin/console debug:router
```
