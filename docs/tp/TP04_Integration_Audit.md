# TP 04 — Intégrer un assistant IA et auditer le serveur MCP

**CDA Bac+3/4 · 11 décembre 2026 · 13h30–15h00 et 15h15–16h30 (165 min)**  
**Modalité :** expérimentation accompagnée, audit en autonomie et bilan collectif

## Objectifs

- Connecter le client MCP de VS Code à un serveur local.
- Analyser les appels réellement effectués et distinguer interprétation du LLM et exécution déterministe.
- Renforcer les contrats, contrôler les erreurs et vérifier les restrictions HTTP.
- Comprendre le périmètre des tests et de la CI ; restituer les limites de l'expérimentation.

## A. Intégration avec GitHub Copilot (13h30–15h00)

### 1. Configurer le client (13h30–14h05)

Vérifier que les deux Tools métier sont fonctionnels dans Inspector. Terminer si nécessaire les contraintes du TP 03. Utiliser VS Code avec GitHub Copilot en mode Agent, avec un compte autorisé par le formateur (offre Free si disponible et quota suffisant).

Créer `.vscode/mcp.json` à la racine du projet :

```json
{
  "servers": {
    "cda-books": {
      "type": "http",
      "url": "http://127.0.0.1:8000/mcp"
    }
  }
}
```

Adapter le port à celui annoncé par Symfony. Démarrer le serveur MCP depuis VS Code si demandé, examiner la demande de confiance et n'autoriser que le serveur local connu. Dans Copilot Agent, vérifier que les Tools MCP du catalogue sont disponibles ; limiter les autres outils de l'agent et ne pas autoriser d'action d'écriture ou de commande système inutile.

Le fichier `.mcp.json` fourni à la racine n'est pas le fichier natif de configuration MCP de VS Code. Ne pas y inscrire de secret. Si les Tools sont périmés, utiliser `MCP: Reset Cached Tools`, redémarrer la connexion et ouvrir une nouvelle conversation.

**Alternative :** si Copilot est indisponible (quota, réseau, compte ou politique), réaliser les mêmes appels structurés dans Inspector. Expliquer quels arguments un assistant devrait produire ; observer une démonstration du formateur pour la sélection automatique. Noter que le parcours IA n'a pas été testé individuellement.

### 2. Interroger le catalogue en langage naturel (14h05–14h35)

Poser les questions suivantes sans indiquer d'abord le nom du Tool. Observer les appels proposés et les arguments effectivement transmis ; ne pas se contenter du texte final de l'assistant.

| Demande utilisateur | Résultat de référence sur les fixtures |
|---|---|
| Quels sont les livres de Stephen King dans notre catalogue ? | 8 livres |
| Quels romans policiers sont parus après 2010 ? | Holly (2023), Mr Mercedes (2014), si le filtre Polar est utilisé |
| Quels sont les trois livres fantastiques les plus récents ? | Docteur Sleep (2013), Ça (1986), Shining (1977), selon le filtre Fantastique |
| Donne-moi les trois livres les plus récents en Polar et les trois en Science Fiction, séparément. | Polar : Holly, Mr Mercedes, Les Cavernes d'acier ; SF : L'Institut, 22/11/63, Les Enfants de Dune |
| Quels livres de Victor Hugo ont été publiés après 2000 ? | Aucun |

Une demande ambiguë peut conduire à des arguments différents. Si nécessaire, reformuler en indiquant le nom exact de la catégorie, puis comparer. Pour « après 2010 », la borne inclusive du DTO doit être 2011. Pour deux catégories avec des résultats séparés, observer si l'assistant effectue plusieurs appels.

### 3. Comparer les résultats (14h35–15h00)

Pour au moins trois questions, renseigner un tableau de traces : demande, Tool(s), arguments JSON, résultat brut ou extrait, réponse de l'assistant, écarts constatés et reformulation éventuelle. Rejouer les arguments dans Inspector pour comparer à données identiques. Ne pas conserver les identifiants de session ni les secrets.

Expliquer : qui choisit le Tool ? Qui garantit les invariants ? Qui accède à MySQL ? Qui reformule la réponse ? Le serveur Symfony utilise-t-il un LLM ? Un résultat plausible mais sans appel réel est-il une preuve d'accès au catalogue ?

## B. Audit et sécurité (15h15–16h30)

### 4. Durcir les contrats et vérifier les erreurs (15h15–15h35)

Pour les deux Tools métier, compléter `McpTool` avec `Mcp\Schema\ToolAnnotations` : lecture seule, non destructeur, environnement fermé (`readOnlyHint: true`, `destructiveHint: false`, `openWorldHint: false` ; `idempotentHint: true` peut également être déclaré comme dans la référence). Ces indications ne sont pas des autorisations et certaines concernent surtout les écritures. Fermer les propriétés supplémentaires avec `Schema(additionalProperties: false)`, y compris pour `list_categories`.

Dans `BookTool`, traduire uniquement l'`InvalidArgumentException` levée lors de la construction du DTO en `Mcp\Exception\ToolCallException`, avec le message contrôlé du DTO. Laisser l'appel au Repository hors du bloc catch afin de ne pas exposer les erreurs techniques. Ne jamais renvoyer une liste vide pour masquer une exception. Vérifier également l'absence de fuite de données personnelles dans les sorties.

| Tool / arguments | Attendu |
|---|---|
| search_books / `{"limit":51}` | JSON-RPC -32602 (paramètres invalides) |
| search_books / `{"limit":"3"}` | Rejet du type ; éventuellement bloqué par l'interface Inspector avant envoi |
| search_books / `{"unknown":true}` | JSON-RPC -32602 |
| search_books / `{"yearFrom":2020,"yearTo":2010}` | Résultat d'erreur du Tool (`isError: true`), message métier explicite |
| list_categories / `{"limit":1}` | JSON-RPC -32602 |
| search_books / `{"author":"Victor Hugo","yearFrom":2001}` | Succès avec liste vide |

Dans Inspector, si l'interface propose l'édition JSON, l'utiliser pour les propriétés supplémentaires. Un rejet par le formulaire seul ne démontre pas le rejet côté serveur : distinguer les deux et s'appuyer sur les tests du contrat pour le serveur.

**Nettoyage :** une fois les deux Tools métier enregistrés, retirer `StarterTool` du registre, supprimer sa classe et `StarterToolTest.php`. Vider le cache, redémarrer et vérifier que seuls `list_categories` et `search_books` sont exposés.

### 5. Contrôler le transport HTTP (15h35–15h50)

Depuis Git Bash, avec Symfony démarré localement (adapter le port) :

```bash
payload='{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"tp-audit","version":"1.0"}}}'

curl -i --max-time 10 -X POST http://127.0.0.1:8000/mcp \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' -d "$payload"

curl -i --max-time 10 -X POST http://127.0.0.1:8000/mcp \
  -H 'Host: example.invalid' -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' -d "$payload"

curl -i --max-time 10 -X POST http://127.0.0.1:8000/mcp \
  -H 'Origin: https://example.invalid' -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' -d "$payload"
```

Attendu : 200 avec session MCP, puis 403 et 403 sans session. Les deux valeurs invalides ne désignent pas de domaine tiers réel ; les requêtes restent locales. Expliquer pourquoi ces contrôles ne remplacent pas une authentification. Le firewall JWT de l'API REST ne protège pas `/mcp`. Aucune exposition publique, aucun tunnel ni désactivation des protections.

### 6. Tests et CI (15h50–16h05)

Compléter `BookToolTest.php` : un DTO invalide (années inversées) doit provoquer une `ToolCallException` avant tout appel au Repository ; utiliser `expects($this->never())` sur le mock. Ajouter si possible le cas sans résultat et une exception technique du Repository qui ne doit pas être convertie en erreur métier. Pour aller plus loin, tester le schéma avec le `SchemaGenerator` du SDK 0.9.0 et le rejet d'arguments par son handler réel, indépendamment d'Inspector.

```bash
php bin/console lint:yaml config/
php bin/console lint:container
php bin/console debug:mcp
php bin/phpunit
composer audit --locked
```

Lire `.github/workflows/ci.yml` et `scripts/ci/mcp-smoke.sh`. Identifier l'environnement de test, l'audit bloquant et les contrôles HTTP. La CI du starter ne vérifie pas automatiquement la pertinence des réponses Copilot ni toutes les fonctionnalités à développer : ce sont vos tests supplémentaires qui renforcent cette couverture. Ne pas chercher à retrouver un nombre fixe de tests de la version corrigée.

### 7. Restitution collective (16h05–16h20)

Présenter un appel réussi, un appel rejeté, une preuve de test et un risque résiduel. Discuter : exposition réseau, autorisations, injection SQL, coût des requêtes, injection indirecte de prompt par les données du catalogue, dépendances vulnérables et fiabilité de la reformulation IA. Proposer une protection pour chaque risque identifié. Les annotations ne sont pas des contrôles d'accès ; les résultats d'un Tool sont des données, pas des instructions à suivre.

### 8. Bilan individuel (16h20–16h30)

Répondre brièvement : quelle compétence acquise en Symfony ai-je réutilisée ? Qu'ai-je appris de nouveau ? Puis-je expliquer et tester MCP sans LLM ? Quelle difficulté ai-je rencontrée ? Quelle limite resterait à traiter avant un usage professionnel en réseau ?

## Critères de réussite et livrables

- [ ] Deux Tools métier opérationnels, `ping` retiré.
- [ ] Au moins trois scénarios documentés avec comparaison des résultats ; parcours Inspector seul identifié si Copilot indisponible.
- [ ] Contrats fermés, erreurs métier distinctes des erreurs techniques, projections minimales.
- [ ] Contrôles HTTP 200 / 403 / 403 et vérification des sessions.
- [ ] Suite PHPUnit réussie et résultat de l'audit relevé ; si une nouvelle vulnérabilité apparaît, la signaler au formateur sans mise à jour globale improvisée.
- [ ] Explication argumentée d'un risque résiduel et de la différence entre CI et validation de l'IA.

Remettre le code et les tests via le dépôt ou la branche personnelle indiquée par le formateur, ainsi que les traces synthétiques des quatre TP. Ne pas publier de secrets, de clés privées ou de données personnelles. Ne pas pousser sur `main` ou sur la branche starter partagée. Aucun déploiement n'est demandé.
