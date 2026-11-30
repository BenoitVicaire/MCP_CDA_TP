# Prise en main MCP — starter

Les dépendances sont verrouillées : Symfony MCP Bundle 0.15.0, MCP PHP SDK 0.9.0, Nyholm PSR-7 1.8.3. Utiliser composer install, pas composer update.

Observer config/packages/mcp.yaml, config/routes/mcp.yaml et config/packages/http_discovery.yaml. Le transport Streamable HTTP est fourni et stdio est désactivé. Identifier le nom du serveur, la route, les restrictions Host/Origin et le registre explicite. Le Tool de diagnostic ping ne dépend d'aucune donnée métier.

```bash
php bin/console lint:yaml config/
php bin/console lint:container
php bin/console debug:config mcp
php bin/console debug:router
php bin/console debug:mcp
php bin/phpunit
symfony server:start --no-tls
```

Vérifier que le serveur écoute exclusivement sur la boucle locale. Dans un second terminal :

```bash
npx @modelcontextprotocol/inspector
```

Conserver la protection par token du proxy Inspector. Choisir Streamable HTTP, URL http://127.0.0.1:8000/mcp (adapter au port annoncé), Connect puis Tools / List Tools. Seul ping doit être visible au départ. L'appeler sans argument ; le contenu utile est status: ok (dans l'enveloppe MCP).

Pour les TP suivants, développer CategoryTool et BookTool et les enregistrer explicitement après implémentation. Vider le cache, redémarrer le serveur et reconnecter Inspector. Dans VS Code, configurer un serveur HTTP local via .vscode/mcp.json selon les consignes du TP ; rafraîchir le cache des Tools si nécessaire. Ne pas exposer le serveur au réseau. Le firewall JWT de l'API REST ne protège pas /mcp.

Références : https://github.com/symfony/mcp-bundle/tree/v0.15.0 et https://modelcontextprotocol.io/specification/2025-11-25 .
