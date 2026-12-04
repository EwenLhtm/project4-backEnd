# Maintenance de l’application

Les services et leurs dépendances sont gérés par Docker. Exécuter les
commandes ci-dessous depuis le dossier `Docker/`, avec le fichier
d’environnement habituellement utilisé pour lancer le stack. Aucune
installation Composer ou npm sur l’hôte n’est requise.

## Fréquence recommandée

| Fréquence | Actions |
| --- | --- |
| Chaque semaine | Vérifier l’état des conteneurs, les journaux et les avis de sécurité Composer/npm. |
| Chaque mois | Appliquer les mises à jour correctives, exécuter les tests et reconstruire les images. |
| Chaque trimestre | Tester la restauration des sauvegardes, vérifier les versions des images et revoir les accès/secrets. |
| Dès qu’un avis critique est publié | Évaluer l’exposition et appliquer le correctif sans attendre la prochaine maintenance planifiée. |

## Procédure de mise à jour

1. **Vérifier le stack** et consulter les erreurs récentes :

   ```bash
   docker compose ps
   docker compose logs --tail=100 backend
   docker compose logs --tail=100 frontend
   ```

2. **Sauvegarder les données** avant toute migration ou mise à jour majeure.
   Exemple de sauvegarde PostgreSQL vers un fichier temporaire dans le
   conteneur, puis copie vers un emplacement sécurisé hors du dépôt :

   ```bash
   docker exec project4-db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc -f /tmp/project4.dump'
   docker cp project4-db:/tmp/project4.dump <chemin-securise>/project4.dump
   ```

   Remplacer `<chemin-securise>` par un chemin local sécurisé, sans saisir les
   chevrons. Ne pas conserver la sauvegarde dans le dépôt.

   Sauvegarder également le volume SeaweedFS avec la procédure de snapshot
   retenue pour l’environnement. Coordonner les deux sauvegardes afin que les
   métadonnées et les fichiers correspondent, puis tester périodiquement leur
   restauration.

3. **Examiner les dépendances** :

   ```bash
   docker exec project4-backend composer audit
   docker exec project4-backend composer outdated
   docker exec project4-frontend npm audit
   docker exec project4-frontend npm outdated
   ```

   Mettre à jour les dépendances de façon ciblée (par exemple avec
   `composer update nom-du-paquet --with-dependencies` ou
   `npm update nom-du-paquet`). Vérifier les changements des fichiers
   `composer.lock` et `package-lock.json`, puis réinstaller dans les volumes
   montés :

   ```bash
   docker exec project4-backend composer install --no-interaction --prefer-dist
   docker exec project4-frontend npm ci
   ```

4. **Valider les changements** dans l’environnement de test :

   ```bash
   docker exec project4-backend php bin/phpunit
   docker exec project4-frontend npm test
   docker exec project4-frontend npm run lint
   docker exec project4-frontend npm run type-check
   docker exec project4-frontend npm run build
   ```

   Le test des fixtures requiert une base de test séparée. Suivre
   [TESTING.md](./TESTING.md) ; ne jamais lancer ces tests contre la base de
   production.

5. **Examiner et appliquer les migrations** pendant la fenêtre prévue :

   ```bash
   docker exec project4-backend php bin/console doctrine:migrations:status
   docker exec project4-backend php bin/console doctrine:migrations:migrate --no-interaction
   ```

   Lire le SQL généré et tester la migration sur une copie de la base avant
   production. Pour les changements incompatibles, prévoir un déploiement
   compatible avec l’ancienne et la nouvelle version, ou une fenêtre de
   maintenance.

6. **Reconstruire et redémarrer les services**, puis vérifier leur état et les
   routes principales :

   ```bash
   docker compose up --build -d
   docker compose ps
   docker compose logs --tail=100 backend
   ```

   Effectuer ensuite un test fonctionnel de connexion, téléversement,
   téléchargement et suppression, sans utiliser de données sensibles réelles.

## Retour arrière

- Conserver l’image précédente et la sauvegarde réalisée avant le déploiement.
- Si le code pose problème, revenir à l’image applicative précédente et
  vérifier sa compatibilité avec le schéma courant.
- Une migration peut supprimer ou transformer des données : revenir à l’ancien
  conteneur ne suffit pas toujours. Restaurer conjointement PostgreSQL et
  SeaweedFS si nécessaire, selon le plan de reprise validé.
- **Ne pas utiliser `docker compose down -v` pour une mise à jour** : cette
  commande supprime les volumes persistants du stack.

## Risques et points d’attention

- Les mises à jour majeures peuvent introduire des changements incompatibles ;
  conserver les fichiers de verrouillage et tester avant déploiement.
- Les migrations de schéma peuvent rendre une restauration ou un retour arrière
  nécessaire. Les migrations existantes comportent notamment des suppressions
  de colonnes ou de tables ; examiner chaque migration.
- Les volumes `postgres_data` et `seaweed_data` contiennent des données
  persistantes et doivent être sauvegardés séparément des images Docker.
- Plusieurs images du Compose utilisent des tags flottants (`latest` ou des
  tags non épinglés). Épingler des versions testées, ou des digests, évite les
  mises à jour imprévues au prochain build.
- Le Compose actuel configure le back-end en mode développement avec le
  débogage activé, lance Vite en mode développement et installe Xdebug dans
  l’image PHP. Cette configuration est destinée au développement ; définir une
  configuration de production distincte avant tout déploiement public.
- Ne jamais versionner ni afficher les secrets du stack dans les journaux,
  tickets ou commandes partagées. Restreindre également l’accès aux interfaces
  d’administration exposées par le Compose.
