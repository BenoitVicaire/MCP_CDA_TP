# TP 02 — Développer le premier Tool métier

**CDA Bac+3/4 · 11 décembre 2026 · 10h45–11h25 (40 min)**  
**Modalité :** analyse guidée (15 min), réalisation (25 min)

## Objectifs

Réutiliser un Repository Doctrine par injection de dépendances, exposer une opération via un attribut PHP, projeter les données et tester le Tool indépendamment de MCP et du LLM.

## 1. Analyser l'existant (15 min)

Avec le formateur, ouvrir `src/Mcp/Tool/StarterTool.php`, `src/Repository/CategoryRepository.php` et `src/Entity/Category.php`. Identifier l'attribut `McpTool`, son namespace, la description et le type de retour. Repérer la méthode `findAllCategoryOrderAlphabetical(string $order = 'ASC'): array`. Ne pas modifier le Repository ni créer une nouvelle requête SQL.

Définir le contrat de l'opération :

| Élément | Attendu |
|---|---|
| Nom MCP | `list_categories` |
| Méthode PHP | `listCategories()` |
| Entrée | Aucun argument |
| Sortie | Liste de tableaux contenant uniquement `id` et `name` |
| Ordre | Alphabétique ASC |
| Catalogue vide | Liste vide |
| Effet | Lecture seule |

## 2. Implémenter et tester (25 min)

Dans `src/Mcp/Tool/CategoryTool.php` :

1. Injecter `CategoryRepository` par le constructeur.
2. Créer la méthode publique `listCategories(): array` avec une description PHPDoc explicite et l'attribut `#[McpTool(name: 'list_categories')]` (namespace `Mcp\Capability\Attribute`).
3. Appeler la méthode existante avec `ASC` et transformer chaque entité en tableau de deux clés. Ne pas retourner directement les entités Doctrine.
4. Ajouter explicitement `App\Mcp\Tool\CategoryTool` dans `registry.tools` du fichier `config/packages/mcp.yaml`, en conservant `StarterTool`.

```bash
php bin/console lint:container
php bin/console cache:clear
php bin/console debug:mcp
```

Redémarrer Symfony et reconnecter Inspector. Vérifier la présence de `ping` et `list_categories`, puis appeler ce dernier avec `{}`. Attendu : 11 catégories triées, aucune autre propriété exposée.

Créer `tests/Mcp/Tool/CategoryToolTest.php`. Utiliser PHPUnit et un mock du Repository, sans connexion à MySQL. Appliquer AAA (Arrange, Act, Assert) :

- Le Repository reçoit `ASC` exactement une fois et retourne deux catégories ; vérifier la projection complète, dans le même ordre.
- Le Repository retourne une liste vide ; vérifier que le Tool retourne `[]`.

Les entités non persistées peuvent avoir un identifiant `null` : ne pas inventer d'identifiant ni modifier les entités pour faciliter le test.

```bash
php bin/phpunit tests/Mcp/Tool/CategoryToolTest.php
```

### Indices facultatifs

- `array_map()` ou une boucle `foreach` permettent de projeter les entités.
- Utiliser `createMock(CategoryRepository::class)`, `expects()`, `with()` et `willReturn()` selon les besoins du test.
- Si le Tool n'apparaît pas, vérifier la classe, son attribut et le registre explicite, puis le cache.

## Critères de réussite

- [ ] Le Tool est visible et appelle le Repository existant.
- [ ] Il retourne les 11 catégories dans l'ordre attendu et uniquement les deux propriétés prévues.
- [ ] Les deux scénarios PHPUnit réussissent.
- [ ] Je peux expliquer pourquoi la méthode est testable sans Inspector ni LLM.

**Trace :** conserver le résultat Inspector, la sortie PHPUnit et un commit local explicite (`feat: expose catalogue categories through MCP`, par exemple). Ne pas pousser sur `main`.

**Transition :** le TP 03 ajoute des arguments, une validation métier et une projection plus riche.
