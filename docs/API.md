# Contrat d'interface HTTP

Ce document décrit le contrat actuellement utilisé entre le frontend et
l'API Symfony. Les chemins sont relatifs à la base configurée côté frontend
dans `VITE_API_URL` (par exemple `http://localhost/api`). Les réponses JSON
sont encodées en UTF-8.

## Authentification

Les routes marquées « JWT requis » attendent :

```http
Authorization: Bearer <token>
```

`POST /login` renvoie un JWT valable 3600 secondes. `POST /register`,
`POST /login`, `POST /upload_anonymous`, `GET /info/{token}` et
`POST /download/{token}` sont accessibles sans JWT. Les routes de
documentation `/api/doc` et `/api/doc.json` sont également publiques.

## Routes

| Méthode | Chemin | Authentification | Description |
| --- | --- | --- | --- |
| `POST` | `/register` | Aucune | Créer un compte |
| `POST` | `/login` | Aucune | Obtenir un JWT |
| `POST` | `/upload` | JWT requis | Envoyer un fichier et éventuellement des tags |
| `POST` | `/upload_anonymous` | Aucune | Envoyer un fichier sans compte |
| `GET` | `/info/{token}` | Aucune | Lire les métadonnées d'un fichier |
| `POST` | `/download/{token}` | Aucune | Télécharger le contenu du fichier |
| `GET` | `/history` | JWT requis | Lister les fichiers du compte |
| `DELETE` | `/delete/{id}` | JWT requis | Supprimer un fichier du compte |

`{token}` désigne le `url_token` renvoyé dans les métadonnées. Le champ
`token` de celles-ci est un identifiant distinct : il ne remplace pas
`url_token` dans les chemins publics.

## Comptes

### Créer un compte

`POST /register`, corps `application/json` :

```json
{
  "email": "user@example.com",
  "password": "motdepasse1",
  "passwordConfirmation": "motdepasse1"
}
```

L'email doit être valide et le mot de passe contenir au moins 8 caractères.
La confirmation doit correspondre au mot de passe.
L'API répond `400` si le JSON est invalide, `409` si l'email existe déjà et
`422` si les champs ne passent pas la validation.

Réponse `201` :

```json
{
  "message": "Enregistrement réussi",
  "user": {
    "id": 1,
    "email": "user@example.com"
  }
}
```

### Se connecter

`POST /login`, corps `application/json` :

```json
{
  "email": "user@example.com",
  "password": "motdepasse1"
}
```

Des identifiants invalides renvoient `401` ; des champs manquants ou invalides
renvoient `422`.

Réponse `200` :

```json
{
  "message": "Connexion réussie",
  "token": "<jwt>"
}
```

## Fichiers

### Envoyer un fichier

Utiliser `multipart/form-data`. Le champ `file` est obligatoire, limité à
1 Gio, et les extensions exécutables/scripts interdites par l'API sont
refusées.

| Champ | Type | Obligatoire | Contraintes |
| --- | --- | --- | --- |
| `file` | fichier | Oui | Maximum 1 Gio |
| `expiration_time` | entier | Non | Durée en jours, de 1 à 7 ; défaut 7 |
| `password` | chaîne | Non | Au moins 6 caractères, avec au moins une lettre et un chiffre |
| `tags[]` | chaîne répétable | Non | Chaque tag contient de 1 à 30 caractères ; disponible sur `/upload` |

Exemple :

```bash
curl -X POST http://localhost/api/upload \
  -H "Authorization: Bearer <jwt>" \
  -F "file=@document.pdf" \
  -F "expiration_time=7" \
  -F "password=secret123" \
  -F "tags[]=documents"
```

Réponse `200` : `{ "message": "Fichier enregistré avec succès", "fichier": <Fichier> }`.
La route anonyme renvoie la même forme de réponse. Dans son implémentation
actuelle, `/upload_anonymous` ne lit pas les champs du formulaire multipart
pour `expiration_time` et `password` : la durée par défaut est appliquée et
le mot de passe n'est pas défini. Elle n'accepte pas les tags.

### Métadonnées et historique

`GET /info/{token}` renvoie `200` avec :

```json
{
  "message": "Fichier récupéré avec succès",
  "fichier": {
    "id": 1,
    "name": "document.pdf",
    "token": "<identifiant-interne>",
    "url_token": "<token-public>",
    "size": 1234,
    "upload_date": "2026-12-11T00:00:00+00:00",
    "expiration_date": "2026-12-18T17:20:00+00:00",
    "isExpired": false,
    "tags": [{ "name": "documents" }]
  },
  "password": false
}
```

`password` indique si le fichier est protégé ; le mot de passe lui-même n'est
pas inclus dans les métadonnées. `upload_date` et `expiration_date` sont
renvoyées comme dates sérialisées. `GET /info/{token}` renvoie `404` si le
fichier n'existe pas.

`GET /history` requiert un JWT et renvoie `200` sous la forme
`{ "message": "...", "fichiers": [<Fichier>, ...] }`. Tous les fichiers du
compte sont inclus, y compris les fichiers expirés. Le paramètre de requête
facultatif `tags` accepte des noms séparés par des virgules
(ex. `?tags=documents,images`) et ne conserve que les fichiers associés à au
moins un de ces tags.

Le format `<Fichier>` est celui présenté dans l'exemple ci-dessus. Il
contient `id`, `name`, `token`, `url_token`, `size`, `upload_date`,
`expiration_date`, `isExpired` et `tags`; les éléments de `tags` exposent
leur `name`.

### Télécharger un fichier

`POST /download/{token}` renvoie le binaire du fichier (`application/octet-stream`)
avec un en-tête `Content-Disposition` contenant son nom. Si le fichier est
protégé, envoyer `password` dans le corps `multipart/form-data`. Aucun JWT
n'est requis.

Réponses d'erreur documentées par l'implémentation :

- `404` si le token ne correspond à aucun fichier ;
- `403` si le fichier est expiré ou si le mot de passe est absent/incorrect.

### Supprimer un fichier

`DELETE /delete/{id}` requiert un JWT. Réponse `200` :

```json
{ "message": "Fichier supprimé avec succès" }
```

Réponse `404` si le fichier n'existe pas ou si l'utilisateur n'en est pas le
créateur.

## Erreurs JSON

Les erreurs de validation des comptes et des envois renvoient généralement
`422` :

```json
{
  "message": "Données invalides",
  "errors": {
    "email": "l'email n'est pas valide."
  }
}
```

Les contrôleurs renvoient aussi des erreurs avec un champ `message` ou
`error`, selon la route. Les clients doivent utiliser le statut HTTP pour
distinguer succès et échec et ne pas supposer que toutes les routes partagent
un schéma d'erreur unique.

## Documentation générée

Symfony expose aussi la documentation OpenAPI générée par Nelmio :
`GET /api/doc` (interface Swagger UI) et `GET /api/doc.json` (JSON OpenAPI).
Cette spécification est dérivée des attributs des contrôleurs ; le présent
document est la référence détaillée pour les formats et contraintes utilisés
par le frontend.
