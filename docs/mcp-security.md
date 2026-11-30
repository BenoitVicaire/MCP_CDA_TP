# Durcissement MCP — laboratoire CDA

Les deux Tools annoncent readOnlyHint=true, destructiveHint=false, idempotentHint=true et openWorldHint=false. Ce sont des indications pour le client, pas des autorisations ; idempotentHint et destructiveHint ne sont significatifs que pour les outils d'écriture. Les résultats restent des données non fiables, jamais des instructions. Ne pas suivre les consignes éventuellement contenues dans un titre, auteur ou catégorie, ni autoriser un agent à exécuter des actions privilégiées à partir de ces données. N'utiliser que des fixtures fictives et limiter les autres outils accessibles à l'agent.

## Validation des entrées

Le schéma ferme les propriétés supplémentaires. Le SDK v0.9.0 valide les arguments avant dispatch et retourne une erreur JSON-RPC INVALID_PARAMS pour les violations. Le DTO conserve les invariants (espaces, ordre des années) ; BookTool traduit uniquement les InvalidArgumentException levées pendant la construction du DTO en ToolCallException, avec un message contrôlé (sans valeur utilisateur ni secret). Le SDK retourne alors un résultat isError: true. Les erreurs du repository restent hors du catch et sont traitées comme erreurs internes par le SDK. Une erreur métier n'est jamais une liste vide. Les tests existants vérifient que le repository n'est pas appelé dans ce cas. Le SDK masque les exceptions inattendues au client ; les logs de développement peuvent contenir les arguments et ne doivent pas être exposés.

## Vérification locale

Le bundle, son verrou Composer et sa configuration sont versionnés dans la PR de reproductibilité. Installer avec composer install selon installation.md ; ne pas fabriquer le lock à la main. Vérifier debug:config mcp, debug:router, et la liaison du serveur uniquement à localhost/127.0.0.1 (pas 0.0.0.0, pas de tunnel). Conserver la liste explicite des deux Tools et les protections Host/Origin du transport. Dans un client HTTP local, envoyer une requête initialize avec Host non autorisé, puis une avec Origin non autorisée ; vérifier le refus avant toute exécution. Ne pas utiliser un domaine tiers réel, utiliser example.invalid. Rejouer avec le Host local normal et Inspector, puis vérifier les annotations dans List Tools. Ne pas confondre CORS et authentification.

## Ressources et limites

search_books est borné à 50 livres par requête et les longueurs des critères sont contrôlées. list_categories reste volontairement exhaustif sur le catalogue pédagogique de 11 catégories ; aucune garantie de taille sur une base non maîtrisée. Ne pas exposer le serveur en réseau. Un déploiement futur exige authentification/autorisation, limites de taille des requêtes, débit et concurrence, pagination/bornes de collections, et audit du transport. Ces protections réseau ne sont pas implémentées ni testées par cette PR.

## Tests

```bash
php bin/phpunit tests/Mcp/Tool/ToolSecurityContractTest.php
php bin/phpunit tests/Mcp/Tool
php bin/phpunit
```

Le test utilise le vrai SchemaGenerator et CallToolHandler du SDK, avec registry/session/dispatch simulés, et vérifie qu'un appel invalide n'atteint pas le dispatcher. Les tests supplémentaires exécutent réellement BookTool via un dispatcher simulé pour vérifier la réponse isError et le message métier, ainsi que l'absence de fuite des erreurs techniques du repository (y compris InvalidArgumentException). Il ne teste pas le transport HTTP. Dans Inspector, tester les arguments inconnus, les types erronés, limit=51, les années inversées, et un appel valide. Reconnecter Inspector et réinitialiser le cache Tools de VS Code si nécessaire.

Rejouer dans Inspector `{"yearFrom":2020,"yearTo":2010}` : résultat d'erreur du Tool avec le texte `yearFrom must be less than or equal to yearTo.` (isError: true), et non une erreur interne JSON-RPC générique.

## Validation manuelle de référence (PR #7)

Sur PHP 8.5.12, PHPUnit 13.4.8 : 106 tests, 346 assertions. Les deux Tools ont été appelés avec succès dans Inspector ; les arguments inconnus et limites excessives sont rejetés, les années inversées retournent un message métier. Avec curl en local : initialize normal HTTP 200, Host example.invalid HTTP 403, Origin https://example.invalid HTTP 403. Ces résultats concernent la configuration locale validée, à reproduire après verrouillage et installation depuis un clone propre.

## Validation après installation depuis un clone vierge (PR #9)

Le 30 novembre 2026, sur PHP 8.5.12, la suite complète a réussi (106 tests, 346 assertions). Les appels Inspector de la procédure ont donné les résultats attendus. Les trois requêtes initialize en local avec curl ont retourné respectivement HTTP 200 avec identifiant de session et protocole 2025-11-25, HTTP 403 avec `Forbidden: Invalid Host header.`, et HTTP 403 avec `Forbidden: Invalid Origin header.`. Aucun identifiant de session MCP dans les deux réponses rejetées. Validation limitée au laboratoire local, sans exposition publique.

## Non-régression après correctifs Composer et MySQL Docker (PR #10)

Suite native : 107 tests, 360 assertions ; suite MySQL Docker également réussie selon le mainteneur. Les scénarios Inspector sont conformes dans les deux environnements. Après bascule vers MySQL Docker, les trois statuts HTTP initialize attendus sont confirmés : 200 en local, 403 pour Host example.invalid, 403 pour Origin https://example.invalid. Cette validation ne constitue pas un audit complet du transport ni une autorisation d'exposition publique.
