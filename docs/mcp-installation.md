# Initialisation du serveur MCP — TP pilote

## Périmètre

Symfony 8.1, API Platform 5, catalogue de fixtures existant. Un seul outil en lecture seule, sans couche Service supplémentaire. Transport Streamable HTTP uniquement. Aucun LLM ni abonnement nécessaire côté serveur.

## 1. Installation locale sur la branche

Le bundle est expérimental. La version stable ciblée est 0.15.0 ; son code utilise le namespace Mcp\Capability\Attribute\McpTool (et non celui de la documentation de développement du SDK). Ne pas installer dev-main.

```bash
composer require symfony/mcp-bundle:0.15.0 nyholm/psr7:^1.8
```

Laisser Flex enregistrer le bundle. Si le script cache:clear échoue avant la configuration, finir les étapes ci-dessous puis relancer les auto-scripts. Si nécessaire, refaire la commande avec --no-scripts, puis exécuter les scripts après configuration. Committer composer.json, composer.lock, symfony.lock et les recettes Flex. Ne pas modifier le minimum-stability global.

## 2. Configuration du serveur

Créer ou adapter config/packages/mcp.yaml :

```yaml
mcp:
    servers:
        default:
            name: 'cda-books'
            version: '0.1.0'
            transports:
                stdio: false
                http: true
            http:
                path: /mcp
                allowed_hosts: ['localhost', '127.0.0.1']
            registry:
                tools: ['App\Mcp\Tool\CategoryTool']
```

Importer le chargeur de routes MCP dans config/routes.yaml si la recette ne l'a pas déjà fait (un seul import) :

```yaml
mcp:
    resource: .
    type: mcp
```

Le serveur est réservé au laboratoire local : démarrer uniquement sur la boucle locale, sans tunnel ni exposition réseau. Le firewall JWT ^/api ne protège pas /mcp. Avant tout déploiement, ajouter une authentification/autorisation adaptée et auditer les autres endpoints. Ne pas désactiver la protection Host/Origin.

## 3. Vérifications

```bash
composer run-script auto-scripts
php bin/console lint:container
php bin/console debug:config mcp
php bin/console debug:router
php bin/console debug:mcp
php bin/phpunit tests/Mcp/Tool/CategoryToolTest.php
```

Les commandes doivent confirmer le Tool list_categories et la route /mcp. Le test unitaire vérifie la délégation et la projection, sans base ni LLM. Exécuter également toute la suite existante.

## 4. Tester avec MCP Inspector

Préparer la base dédiée conformément au README. Démarrer le serveur Symfony local (utiliser une URL HTTP locale ; vérifier le port annoncé) :

```bash
symfony server:start --no-tls
```

Dans un autre terminal :

```bash
npx @modelcontextprotocol/inspector
```

Ouvrir l'interface indiquée, conserver le proxy local et sa protection par token, choisir Streamable HTTP, saisir http://127.0.0.1:8000/mcp (adapter au port annoncé), Connect, Tools, List Tools, puis Run Tool pour list_categories sans arguments.

Résultat attendu après chargement du catalogue : 11 catégories, triées par nom, uniquement id et name. Un catalogue vide doit retourner une liste vide. Le SDK encapsule le résultat dans le protocole MCP ; observer le résultat plutôt que supposer sa forme JSON-RPC exacte.

Si une erreur Origin apparaît, examiner les en-têtes et autoriser uniquement l'origine locale exacte nécessaire (p. ex. http://localhost:6274), sans wildcard. Le proxy Inspector évite normalement une requête directe du navigateur ; ne pas élargir CORS sans besoin.

## 5. Critères avant merge

- Dépendances et recettes Flex installées, verrouillées et versionnées.
- Configuration MCP et import de routes versionnés.
- Conteneur valide, route et Tool visibles.
- Tests unitaires et suite existante réussis.
- Initialisation et appel réels via Inspector réussis sur les fixtures.
- Serveur local uniquement ; aucune exposition des utilisateurs ou des secrets.

Références : https://github.com/symfony/mcp-bundle/tree/v0.15.0 ; https://github.com/modelcontextprotocol/inspector ; https://symfony.com/doc/current/ai/bundles/mcp-bundle.html (la documentation courante peut viser une version différente).
