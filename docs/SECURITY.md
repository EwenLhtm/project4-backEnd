# Résultats de l'analyse de sécurité

## Périmètre

Analyse statique du code et de la configuration du dépôt. Aucun test dynamique,
test d'intrusion, audit des dépendances ou contrôle de l'infrastructure de
production n'a été exécuté. Les constats dépendant de la configuration de
déploiement sont donc conditionnels.

## Synthèse des constats

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | `.env` | 53-55 | Passphrase JWT définie dans un fichier versionné ; si elle est utilisée en production, une fuite de la clé privée pourrait permettre de fabriquer des tokens. | 8/10 |
| 2 | 🟡 MEDIUM | `src/Service/FichierService.php`; `config/packages/security.yaml`; `src/Controller/FichierController.php` | 46; 37-38; 204, 262 | Les liens publics utilisent un jeton de 40 bits ; une devinette réussie peut donner accès aux informations ou au téléchargement du fichier. | 8/10 |
| 3 | 🟡 MEDIUM | `.env` | 18 | Le mode `dev` est la valeur par défaut ; s'il n'est pas remplacé en production, des informations de débogage pourraient être exposées. | 8/10 |

## Analyse et décisions recommandées

### 1. Passphrase JWT dans `.env` — priorité haute

Une valeur fixe est présente dans le fichier versionné et la configuration JWT
la lit comme passphrase. Le dépôt ne permet pas de confirmer que cette valeur
est utilisée en production ni que la clé privée correspondante y est déployée.

**Décision :** vérifier la configuration de production avant déploiement.
Retirer les secrets des valeurs suivies par Git et fournir une valeur unique
via le gestionnaire de secrets de l'environnement. Si la passphrase protège
une clé utilisée, renouveler la paire de clés et invalider les tokens existants.

### 2. Jetons de partage — priorité moyenne

Les jetons d'URL sont générés avec 5 octets aléatoires (40 bits), alors que les
routes d'information et de téléchargement sont publiques. L'exploitation
dépend notamment de la possibilité d'effectuer de nombreuses requêtes ; aucun
limiteur de débit n'est visible dans la configuration examinée.

**Décision :** augmenter l'entropie des jetons (au moins 128 bits) et ajouter
une limitation de débit. Réévaluer également quelles métadonnées sont
nécessaires sur les routes publiques.

### 3. Mode d'exécution Symfony — priorité moyenne

Le dépôt définit `APP_ENV=dev` par défaut. La configuration de déploiement peut
la remplacer, mais cela n'est pas vérifiable dans le dépôt seul.

**Décision :** imposer et vérifier `APP_ENV=prod` et `APP_DEBUG=0` en
production, puis confirmer qu'une erreur ne renvoie pas de détails de débogage.

## Critères de clôture

- Les secrets de production sont fournis hors du dépôt et toute clé exposée
  est renouvelée.
- Les jetons de partage ont une entropie suffisante et les requêtes publiques
  sont limitées en débit.
- Le déploiement de production utilise le mode prod sans débogage.
- Une vérification de configuration et un test de déploiement confirment ces
  protections.
