# Rapport de performance

## Résumé

L'endpoint de documentation a été testé à travers Nginx vers l'application
Docker. Les 100 requêtes de mesure ont retourné HTTP 200. Le temps p95 mesuré
est de 632 ms ; cette route de génération OpenAPI n'est pas représentative à
elle seule des endpoints métier.

## Environnement et résultat

- **Date :** 24 novembre 2026
- **Endpoint :** `GET http://127.0.0.1/api/doc`
- **Chemin réseau :** hôte Windows → Nginx Docker → conteneur PHP
- **Charge :** 5 requêtes de chauffe, puis 100 requêtes séquentielles, une
  connexion client par requête
- **Outil :** `curl`

| Mesure | Résultat |
| --- | ---: |
| Réponses réussies | 100/100 HTTP 200 |
| Taille reçue par curl | 8 983 octets |
| Temps total minimum | 369 ms |
| Temps total moyen | 444 ms |
| Temps total p50 | 400 ms |
| Temps total p95 | 632 ms |
| Temps total p99 | 862 ms |
| Temps total maximum | 1 018 ms |
| TTFB p95 | 632 ms |
| Premier appel observé, à froid | 4,01 s |

Le premier appel à froid est séparé des 100 requêtes après chauffe. Les temps
curl incluent la traversée locale de Nginx et le lancement du client ; ils ne
sont pas une mesure isolée du temps CPU PHP.

Extrait des logs d'accès Apache du conteneur backend (horodatages UTC) :

```text
172.18.0.4:80 ... [24/Nov/2026:14:46:34 +0000] "GET /api/doc HTTP/1.1" 200 ...
172.18.0.4:80 ... [24/Nov/2026:14:46:35 +0000] "GET /api/doc HTTP/1.1" 200 ...
172.18.0.4:80 ... [24/Nov/2026:14:46:36 +0000] "GET /api/doc HTTP/1.1" 200 ...
```

Instantané `docker stats` pris après le test, au repos : backend **69,18 MiB**,
Nginx **12,91 MiB**, CPU affiché **0,00 %** pour les deux. Ce relevé ponctuel
n'est pas un pic de consommation pendant la charge.

Une tentative antérieure avec le serveur PHP de l'hôte a échoué, car les
dépendances ne sont pas installées localement. Elle n'est pas pertinente pour
ce déploiement Docker et n'est pas incluse dans les mesures ci-dessus.

## Budget de performance proposé

Ces seuils sont des objectifs à valider, pas des mesures actuelles.

### API

- Pour une petite réponse JSON, hors téléversement et appels au stockage :
  **TTFB p95 ≤ 300 ms** en environnement de recette.
- Suivre également les temps p50/p95/p99, le débit et le taux d'erreur.
- Mesurer séparément les opérations de stockage et les téléversements, car
  leur durée dépend de SeaweedFS et de la taille des fichiers.

La mesure de `/api/doc` dépasse le seuil proposé pour une petite réponse JSON,
mais cette route génère la documentation OpenAPI ; elle doit être comparée
séparément et ne suffit pas à conclure que les routes métier dépassent leur
budget.

### Front-end

Le dépôt examiné contient le back-end, sans application front-end à mesurer.
Pour le navigateur, viser au 75e percentile :

- **LCP ≤ 2,5 s** ;
- **INP ≤ 200 ms** ;
- **CLS ≤ 0,1** ;
- **TTFB ≤ 800 ms**.

Ces indicateurs devront être recueillis sur le front-end déployé, avec des
conditions réseau et appareils représentatives. Aucune capture ou métrique
de navigateur n'a été produite lors de cet essai.

## Relance du test dans Docker

Pour répéter le test ou mesurer une route métier :

1. vérifier les services et leur état avec `docker ps` ;
2. vérifier les routes dans le conteneur backend :
   `docker exec <conteneur_backend> php bin/console debug:router` ;
3. appeler l'URL publiée de l'API depuis l'hôte et chauffer l'endpoint avec
   quelques requêtes ;
4. effectuer au moins 100 requêtes séquentielles, puis répéter avec une
   concurrence contrôlée ;
5. enregistrer les statuts HTTP, les temps de réponse et les tailles de
   réponse ; calculer p50/p95/p99 et le taux d'erreur ;
6. joindre les logs du conteneur (`docker logs --tail=100 <conteneur_backend>`)
   et préciser l'image, les ressources allouées, l'environnement et la
   concurrence.

Le Compose présent dans ce dépôt ne déclare pas de service API ; utiliser le
conteneur backend du stack Docker qui exécute réellement l'application. Ne pas
comparer des résultats du serveur PHP intégré de développement avec les
objectifs de production.
