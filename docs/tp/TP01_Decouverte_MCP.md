# TP 01 — Découvrir un serveur MCP

**CDA Bac+3/4 · 11 décembre 2026 · 9h50–10h30 (40 min)**  
**Modalité :** guidée · **Niveau :** initiation

## Objectifs

- Identifier le Host, le client, le serveur, le transport et les Tools.
- Démarrer le serveur Symfony local et découvrir une capacité MCP sans LLM.
- Observer le cycle d'initialisation et le contrat d'un Tool.

## 1. Préparer le poste (25 min)

Le dépôt de départ est [pedagogie/starter](https://github.com/evaluationWeb/experimentation_mcp_cda/tree/pedagogie/starter). Les dépendances sont déjà verrouillées. PHP 8.5, Composer, Git, MySQL 8.4 (natif ou Docker), Symfony CLI et Node.js/npm sont requis. L'installation des outils système et idéalement des dépendances doit être préparée avant la journée.

```bash
git clone --branch pedagogie/starter --single-branch https://github.com/evaluationWeb/experimentation_mcp_cda.git
cd experimentation_mcp_cda
```

Si le poste est déjà préparé, ne pas recloner ni recharger les fixtures inutilement. Suivre `docs/installation.md` et, si nécessaire, `docs/docker.md` : configurer les fichiers locaux DEV et TEST, installer avec `composer install`, générer les clés JWT, appliquer les migrations et charger les fixtures. Les deux bases doivent être distinctes, avec des comptes dédiés. Ne jamais utiliser de données réelles. Ne pas exécuter `composer update`.

Vérifier la cible avant les tests et les opérations destructives :

```bash
php bin/console dbal:run-sql "SELECT DATABASE(), VERSION(), CURRENT_USER()"
php bin/console --env=test dbal:run-sql "SELECT DATABASE(), VERSION(), CURRENT_USER()"
php bin/console doctrine:schema:validate
php bin/console dbal:run-sql "SELECT COUNT(*) AS total FROM book"
php bin/console dbal:run-sql "SELECT COUNT(*) AS total FROM category"
php bin/phpunit
```

Attendu : 50 livres, 11 catégories, suite du starter réussie. En cas de difficulté d'installation, solliciter le formateur pour utiliser un poste préparé, plutôt que consommer le temps des TP suivants.

## 2. Observer la configuration et appeler un Tool (15 min)

Examiner `config/packages/mcp.yaml`, `config/routes/mcp.yaml`, `config/packages/http_discovery.yaml` et `src/Mcp/Tool/StarterTool.php`.

Relever le nom du serveur, son URL, le transport activé, les Host autorisés et la classe enregistrée. Expliquer pourquoi `CategoryTool` et `BookTool` ne sont pas encore exposés.

```bash
php bin/console debug:config mcp
php bin/console debug:mcp
symfony server:start --no-tls
```

Vérifier que le serveur écoute exclusivement sur la boucle locale, sans tunnel. Dans un autre terminal :

```bash
npx @modelcontextprotocol/inspector
```

Conserver le token de protection du proxy Inspector. Sélectionner **Streamable HTTP**, saisir `http://127.0.0.1:8000/mcp` (adapter au port annoncé), puis Connect, Tools, List Tools. Exécuter `ping` sans argument (`{}`). Observer les échanges si l'interface le permet : `initialize`, `notifications/initialized`, `tools/list`, `tools/call` dans la révision 2025-11-25 utilisée ici.

### Résultat attendu

- Un seul Tool : `ping`.
- Le contenu utile du résultat est `{"status":"ok"}` ; l'enveloppe MCP peut varier selon le client.
- Le serveur n'interroge ni MySQL ni un LLM pour cet appel.

### Questions de compréhension

1. Quel composant joue le rôle de client dans cette expérience ?
2. À quoi sert `tools/list` ? En quoi diffère-t-il de `tools/call` ?
3. Pourquoi l'API REST et MCP peuvent-ils coexister dans Symfony ?

### Indice facultatif

Si un Tool n'apparaît pas après un changement, vérifier le registre, vider le cache Symfony, redémarrer le serveur et reconnecter Inspector. Ne pas désactiver les restrictions Host/Origin.

## Critères de réussite et traces

- [ ] Le catalogue et les tests du socle sont opérationnels.
- [ ] Je sais retrouver la configuration MCP et expliquer le rôle du registre.
- [ ] J'ai exécuté `ping` et obtenu le statut attendu.
- [ ] J'ai conservé une capture du résultat et mes réponses aux trois questions, sans identifiant de session ni secret.

**Transition :** le TP 02 remplace progressivement le diagnostic par une fonctionnalité métier.
