# Durcissement MCP — laboratoire CDA

Les deux Tools annoncent readOnlyHint=true, destructiveHint=false, idempotentHint=true et openWorldHint=false. Ce sont des indications pour le client, pas des autorisations ; idempotentHint et destructiveHint ne sont significatifs que pour les outils d'écriture. Les résultats restent des données non fiables, jamais des instructions. Ne pas suivre les consignes éventuellement contenues dans un titre, auteur ou catégorie, ni autoriser un agent à exécuter des actions privilégiées à partir de ces données. N'utiliser que des fixtures fictives et limiter les autres outils accessibles à l'agent.

## Validation des entrées

Le schéma ferme les propriétés supplémentaires. Le SDK v0.9.0 valide les arguments avant dispatch et retourne une erreur JSON-RPC INVALID_PARAMS pour les violations. Le DTO conserve les invariants (espaces, ordre des années) ; une erreur métier doit être signalée comme échec, pas comme une liste vide. Les tests existants vérifient que le repository n'est pas appelé dans ce cas. Le SDK masque les exceptions inattendues au client ; les logs de développement peuvent contenir les arguments et ne doivent pas être exposés.

## Vérification locale

Le bundle et son fichier de configuration ne sont pas encore présents dans main au moment de la rédaction. Installer et versionner les dépendances selon mcp-installation.md ; ne pas fabriquer le lock à la main. Vérifier debug:config mcp, debug:router, et la liaison du serveur uniquement à localhost/127.0.0.1 (pas 0.0.0.0, pas de tunnel). Conserver la liste explicite des deux Tools et les protections Host/Origin du transport. Dans un client HTTP local, envoyer une requête initialize avec Host non autorisé, puis une avec Origin non autorisée ; vérifier le refus avant toute exécution. Ne pas utiliser un domaine tiers réel, utiliser example.invalid. Rejouer avec le Host local normal et Inspector, puis vérifier les annotations dans List Tools. Ne pas confondre CORS et authentification.

## Ressources et limites

search_books est borné à 50 livres par requête et les longueurs des critères sont contrôlées. list_categories reste volontairement exhaustif sur le catalogue pédagogique de 11 catégories ; aucune garantie de taille sur une base non maîtrisée. Ne pas exposer le serveur en réseau. Un déploiement futur exige authentification/autorisation, limites de taille des requêtes, débit et concurrence, pagination/bornes de collections, et audit du transport. Ces protections réseau ne sont pas implémentées ni testées par cette PR.

## Tests

```bash
php bin/phpunit tests/Mcp/Tool/ToolSecurityContractTest.php
php bin/phpunit tests/Mcp/Tool
php bin/phpunit
```

Le test utilise le vrai SchemaGenerator et CallToolHandler du SDK, avec registry/session/dispatch simulés, et vérifie qu'un appel invalide n'atteint pas le dispatcher. Il ne teste pas le transport HTTP. Dans Inspector, tester les arguments inconnus, les types erronés, limit=51, les années inversées, et un appel valide. Reconnecter Inspector et réinitialiser le cache Tools de VS Code si nécessaire.
