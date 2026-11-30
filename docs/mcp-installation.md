# Initialisation du serveur MCP — TP pilote

## Périmètre

Symfony 8.1, API Platform 5, catalogue de fixtures existant. Deux outils en lecture seule, sans couche Service supplémentaire. Transport Streamable HTTP uniquement. Aucun LLM ni abonnement nécessaire côté serveur.

## 1. Installation et verrouillage des dépendances

Le bundle est expérimental. La version stable ciblée est 0.15.0 ; son code utilise le namespace Mcp\Capability\Attribute\McpTool (et non celui de la documentation de développement du SDK). Ne pas installer dev-main.

```bash
composer require symfony/mcp-bundle:0.15.0 mcp/sdk:0.9.0 nyholm/psr7:^1.8
```

Cette commande est réservée au mainteneur si les dépendances ne sont pas encore verrouillées. Après finalisation, utiliser composer install conformément à [la procédure d'installation](installation.md). Laisser Flex enregistrer le bundle. Si le script cache:clear échoue avant la configuration, finir les étapes ci-dessous puis relancer les auto-scripts. Si nécessaire, refaire la commande avec --no-scripts, puis exécuter les scripts après configuration. Committer composer.json, composer.lock, symfony.lock et les recettes Flex. Ne pas modifier le minimum-stability global.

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
                allowed_origins: []
            registry:
                tools: ['App\Mcp\Tool\CategoryTool', 'App\Mcp\Tool\BookTool']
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

Les commandes doivent confirmer les Tools list_categories et search_books et la route /mcp. Le test unitaire vérifie la délégation et la projection, sans base ni LLM. Exécuter également toute la suite existante.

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

## 6. Recherche multicritère via MCP

Ajouter BookTool à la liste registry.tools de la configuration locale (voir section 2), vider le cache et redémarrer le serveur puis reconnecter Inspector et Copilot pour rafraîchir la liste des Tools.

```bash
php bin/console cache:clear
php bin/console debug:mcp
php bin/phpunit tests/Mcp/Tool/BookToolTest.php
php bin/phpunit tests/Integration/Repository/BookRepositorySearchTest.php
```

Les tests Foundry nécessitent une base de test dédiée jetable (voir docs/book-search.md).

Arguments Inspector : `{"author":"Stephen King","category":"Polar","yearFrom":2011,"limit":5}`. Résultat attendu avec AppFixtures : Holly (2023), Mr Mercedes (2014), avec toutes leurs catégories. Tester aussi un auteur absent (liste vide), une limite de 51 et une période inversée (erreur, jamais une requête SQL). La forme exacte de l'erreur MCP dépend du SDK installé ; contrôler dans Inspector que l'appel invalide est signalé comme erreur et non comme résultat réussi.

Prompt Copilot : « Quels livres de Stephen King classés Polar ont été publiés après 2010 ? Utilise search_books. » Vérifier les arguments et l'appel réel.

Le Tool expose uniquement id, title, author, year, categories ; ni utilisateur, ni couverture, ni sérialisation directe des entités. Le Repository sélectionne d'abord les livres avec la limite, puis hydrate toutes les catégories par une jointure non limitée sur leurs identifiants. Au plus deux requêtes SELECT pour cette recherche sur une base sans chargements supplémentaires spécifiques ; aucune requête de catégories par livre. L'ordre des livres est préservé. Vérifier le nombre de requêtes via les logs/profiler locaux.

## 7. Contrat JSON Schema et portabilité

Avec mcp/sdk v0.9.0, les paramètres PHP nullable sont normalement décrits par un tableau de types JSON Schema. Inspector signale un risque de portabilité, pas une violation de JSON Schema. Les attributs Schema(definition: ...) de BookTool remplacent ces tableaux par des branches anyOf, sans changer les signatures PHP ni le caractère facultatif des paramètres. Les contraintes de longueur et les bornes numériques sont exposées. Le DTO reste responsable des invariants métier (notamment les chaînes vides après trim et la cohérence des années). Les longueurs du schéma s'appliquent aux chaînes brutes avant normalisation. anyOf améliore la compatibilité avec certains clients mais ne garantit pas la prise en charge universelle de null.

```bash
composer show mcp/sdk
php bin/phpunit tests/Mcp/Tool/BookToolSchemaTest.php
php bin/phpunit tests/Mcp/Tool/BookToolTest.php
php bin/console cache:clear
``

Redémarrer Symfony, reconnecter Inspector et relancer List Tools. Vérifier la disparition des cinq avertissements concernant les tableaux type, les contraintes exposées, les appels sans filtre et avec null explicite, ainsi que les erreurs pour une limite excessive et des années inversées. Dans VS Code, utiliser MCP: Reset Cached Tools, redémarrer le serveur MCP et ouvrir une nouvelle conversation Agent si nécessaire. Rejouer les scénarios fonctionnels. Ne pas supprimer la validation serveur même lorsque le client contrôle le schéma.

## 8. Durcissement MCP (laboratoire local)

Voir [les contrôles de sécurité MCP](mcp-security.md), les tests du contrat et la procédure de vérification du transport avant merge.
