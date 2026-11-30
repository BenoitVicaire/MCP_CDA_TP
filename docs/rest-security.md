# Durcissement REST — audit du 30 novembre 2026

Les lectures du catalogue et les Tools MCP restent inchangés. L'inscription et la connexion restent publiques. La liste et la suppression des comptes sont réservées aux administrateurs ; la lecture et la modification d'un compte sont autorisées à son propriétaire ou à un administrateur. Les expressions de sécurité API Platform complètent le firewall JWT. Les groupes d'écriture n'autorisent ni les rôles ni le hash du mot de passe ; les attributs supplémentaires sont refusés. La création d'une catégorie exige ROLE_ADMIN et retourne 201. Le tri est limité à ASC/DESC au niveau route et repository. Le mot de passe fourni doit avoir 12 à 128 caractères ; null en modification signifie pas de nouveau mot de passe.

## Validation

Exécuter php bin/phpunit tests/Security/RestAccessTest.php puis php bin/phpunit. Vérifier les routes via debug:router. Les tests ajoutés couvrent le refus anonyme et le tri invalide ; compléter la validation dynamique avec deux comptes distincts et un administrateur : GET/PUT/PATCH du compte tiers doivent être refusés, les opérations sur son propre compte autorisées, les tentatives de modification des rôles refusées et DELETE réservé à l'administrateur. Tester également une inscription valide et invalide, les mots de passe courts et la création de catégorie.

La limitation des tentatives de connexion nécessite le composant symfony/rate-limiter et une validation locale ; aucune modification manuelle du lock Composer dans cette PR. Prévoir login_throttling (5 tentatives par minute) après installation via Composer, et vérifier que les demandes légitimes et les tests restent compatibles. L'audit des dépendances, la pagination des collections et le durcissement MCP/Docker restent des travaux distincts. Aucune prétention de validation en production.

## Tests authentifiés

UserAuthorizationTest utilise Foundry et ResetDatabase : configurer une base de test dédiée et jetable (voir docs/book-search.md) avant exécution. Le test crée trois comptes indépendants avec UserFactory, sans identifiants fixes. Seul le décodage JWT est simulé ; le fournisseur Doctrine, le firewall, les expressions API Platform, la désérialisation, la validation et la persistance sont réels. Les vérifications après refus relisent les données après clear de l'EntityManager. La signature cryptographique, l'expiration JWT et le login réel ne sont pas couverts par cette classe.

```bash
php bin/phpunit tests/Security/UserAuthorizationTest.php
php bin/phpunit
```

## Comportement PUT du compte utilisateur

Le PUT standard d'API Platform peut reconstruire la ressource et provoquer un conflit avec UniqueEntity sur l'adresse existante avant persistance. Sur cette seule opération, standard_put: false conserve la sémantique historique de mise à jour des propriétés fournies, comme PATCH. C'est un choix de compatibilité explicite, et non un remplacement complet au sens REST. Les rôles, le hash et l'identifiant restent hors des groupes d'écriture. Les tests vérifient également le rejet d'une adresse appartenant à un tiers et la conservation du rôle administrateur après PUT. Pour une future API strictement REST, préférer PATCH ou un DTO d'entrée et une orchestration explicite du remplacement.
