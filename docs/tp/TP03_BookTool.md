# TP 03 — Développer un Tool de recherche multicritère

**CDA Bac+3/4 · 11 décembre 2026 · 11h25–12h30 (65 min)**  
**Modalité :** semi-autonomie

## Objectifs

Réutiliser un DTO et un Repository, définir les arguments d'un Tool, distinguer la validation structurelle de la validation métier, limiter les données exposées et vérifier les résultats.

## 1. Étudier le contrat (11h25–11h35)

Lire `src/DTO/BookSearchCriteria.php`, `src/Repository/BookRepository.php` et `docs/book-search.md`. Le DTO et la recherche Doctrine sont déjà fournis. Identifier `search()` et `searchWithCategories()` ; expliquer pourquoi la seconde est adaptée à une projection qui contient toutes les catégories et évite une requête supplémentaire par livre.

Le Tool doit être nommé `search_books`. La méthode PHP `searchBooks` accepte les six paramètres suivants :

| Paramètre | Type PHP | Défaut | Règle |
|---|---|---|---|
| title | ?string | null | Sous-chaîne, 1–100 caractères |
| author | ?string | null | Sous-chaîne, 1–50 caractères |
| category | ?string | null | Nom exact, 1–50 caractères |
| yearFrom | ?int | null | 1000–9998, inclusif |
| yearTo | ?int | null | 1000–9998, inclusif |
| limit | int | 10 | 1–50 |

Les critères renseignés sont cumulés avec AND. L'année de début ne doit pas dépasser l'année de fin. Les chaînes blanches sont refusées après normalisation dans le DTO. Les résultats sont triés du plus récent au plus ancien, puis titre et identifiant croissants.

## 2. Implémenter la recherche (11h35–12h00)

Compléter `src/Mcp/Tool/BookTool.php` :

1. Injecter `BookRepository` et déclarer la méthode, son attribut `McpTool` et sa PHPDoc (décrire chaque argument et le tri).
2. Construire `BookSearchCriteria` avec les paramètres reçus. Réutiliser ses invariants, sans les réimplémenter.
3. Appeler `searchWithCategories($criteria)`.
4. Projeter chaque livre sur `id`, `title`, `author`, `year` (entier ou null si la date est absente) et `categories` (liste de noms distincts, triés alphabétiquement). Ne jamais exposer l'utilisateur, la couverture, le résumé ou les entités brutes.
5. Ajouter `App\Mcp\Tool\BookTool` au registre explicite, vérifier le conteneur et redémarrer/reconnecter Inspector.

**Exemple de forme attendue** (identifiant non fixé) :

```json
{
  "id": 27,
  "title": "Holly",
  "author": "Stephen King",
  "year": 2023,
  "categories": ["Polar", "Thriller"]
}
```

Ne pas coder ces valeurs en dur. Une recherche infructueuse renvoie une liste vide, et une erreur de validation ne doit jamais être convertie en liste vide.

## 3. Observer et enrichir le contrat (12h00–12h15)

Dans Inspector, examiner le schéma généré à partir de la signature et de la PHPDoc. Identifier les contraintes absentes et les éventuels avertissements sur les types nullables.

Avec `Mcp\Capability\Attribute\Schema` (SDK 0.9.0), rendre explicites les bornes de `limit` et des années, les longueurs des chaînes et l'alternative `null` des cinq paramètres facultatifs. Pour les paramètres nullables, utiliser `Schema(definition: ...)` et `anyOf`. Fermer les propriétés supplémentaires avec `#[Schema(additionalProperties: false)]` sur la méthode. Conserver les valeurs par défaut et les invariants du DTO.

**Indice de syntaxe facultatif** pour un seul paramètre (à adapter aux autres) :

```php
#[Schema(definition: [
    'anyOf' => [
        ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
        ['type' => 'null'],
    ],
])]
?string $author = null,
```

Le schéma contrôle les chaînes brutes avant le DTO. Il n'exprime pas ici la cohérence entre les deux années ; celle-ci reste une règle du DTO. La traduction des erreurs métier vers MCP sera finalisée au TP 04.

## 4. Vérifier les résultats (12h15–12h30)

Tester avec Inspector sur les fixtures non modifiées :

| Arguments JSON | Attendu |
|---|---|
| `{}` | 10 livres maximum, du plus récent au plus ancien |
| `{"author":"Stephen King"}` | 8 livres |
| `{"author":"Stephen King","limit":3}` | Holly (2023), L'Institut (2019), Mr Mercedes (2014) |
| `{"author":"Stephen King","category":"Polar","yearFrom":2011}` | Holly et Mr Mercedes |
| `{"author":"Victor Hugo","yearFrom":2001}` | Liste vide |
| `{"author":null,"limit":1}` | Un livre |

Créer `tests/Mcp/Tool/BookToolTest.php` : avec un Repository mocké, vérifier au minimum la construction du DTO transmis et la projection d'un livre (date et catégories comprises). Tester le scénario vide si le temps le permet ; le TP 04 complétera les cas invalides. Utiliser les entités ou les fixtures de test sans dépendre des identifiants de DEV.

```bash
php bin/phpunit tests/Mcp/Tool/BookToolTest.php
php bin/phpunit tests/Integration/Repository/BookRepositorySearchTest.php
```

Vérifier que la base TEST est isolée avant les tests d'intégration Foundry.

## Critères de réussite

- [ ] Le Tool est découvert et exploite le DTO et le Repository existants.
- [ ] Les six paramètres facultatifs et leurs contraintes sont visibles dans Inspector.
- [ ] Les recherches combinées, le tri et les limites sont corrects.
- [ ] La projection n'expose que les cinq propriétés autorisées.
- [ ] Au moins un test unitaire significatif réussit.

**Trace :** conserver deux résultats Inspector (recherche combinée et absence de résultat), le résultat PHPUnit et un commit local. Si le temps manque, terminer d'abord la recherche valide et ses tests ; reprendre le schéma au TP 04 avant l'audit.
