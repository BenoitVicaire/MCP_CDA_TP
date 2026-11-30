# Intégration continue GitHub Actions

Le workflow [CI Symfony](../.github/workflows/ci.yml) s'exécute sur les pull requests ciblant main ou pedagogie/starter, les push vers ces branches et à la demande. Les permissions du jeton sont limitées à contents: read ; le checkout ne conserve pas ses identifiants. Les actions sont référencées par SHA de commit, avec leur version en commentaire. Aucun déploiement n'est réalisé.

## Environnement

Runner Ubuntu 24.04, PHP 8.5, Composer 2 et service MySQL 8.4 temporaire. Le port hôte est attribué par GitHub Actions. APP_ENV=test est défini pour tout le job : Doctrine ajoute le suffixe _test à mcp_ci. Le compte SQL mcp_ci dispose de droits uniquement sur mcp_ci_test. Les identifiants du workflow sont fictifs et réservés au runner jetable, jamais à un serveur réel. Les clés JWT sont générées pour chaque exécution.

## Contrôles bloquants

1. Validation stricte de Composer et audit du verrou (production et développement).
2. Installation depuis composer.lock et contrôle des prérequis PHP.
3. Génération des clés JWT, lint YAML et conteneur, découverte MCP.
4. Migration initiale et validation du mapping/schéma.
5. Suite PHPUnit du socle et test de diagnostic ping ; les tests des deux Tools métier seront écrits pendant les TP.
6. Chargement du catalogue de fixtures sur la base de test jetable.
7. Smoke test du transport MCP avec le serveur PHP local : initialize valide HTTP 200 avec identifiant de session, Host interdit HTTP 403, Origin interdite HTTP 403, absence d'identifiant de session sur les refus.

Tout échec fait échouer le job. Le smoke test ne remplace pas les scénarios fonctionnels Inspector ni les tests du SDK. La CI n'utilise ni la base native ni le Compose DEV/TEST du poste, et ne nécessite aucun secret de production.

La version PHP 8.5 est la référence validée localement. Les tags PHP/Composer/MySQL autorisent les correctifs de maintenance ; les dépendances applicatives restent verrouillées. Cette première CI ne prétend pas valider PHP 8.4, la livraison de mails ou un déploiement public.

## Validation des travaux

Ouvrir l'onglet Checks ou Actions sur GitHub, consulter la première exécution et analyser tout échec avant merge. Ne pas fusionner le starter dans main. La CI valide le socle et le transport, pas la réalisation des deux Tools métier.
