# Recherche multicritère du catalogue

Cette étape est indépendante de MCP et d'API Platform. Le futur Tool et un éventuel State Provider pourront réutiliser `BookRepository::search(BookSearchCriteria $criteria)` sans dupliquer la requête.

## Contrat

| Critère | Règle |
|---|---|
| title | Sous-chaîne, insensible à la casse selon la base |
| author | Sous-chaîne, insensible à la casse selon la base |
| category | Nom exact (insensible à la casse selon la base) |
| yearFrom | Année minimale inclusive |
| yearTo | Année maximale inclusive |
| limit | 10 par défaut, de 1 à 50 |

Les critères non nuls sont combinés par AND. Les espaces aux extrémités sont retirés ; une chaîne vide fournie explicitement est refusée. Les caractères %, _ et ! sont recherchés littéralement. L'insensibilité aux accents dépend de la collation SQL, sans garantie de normalisation supplémentaire.

Le DTO readonly valide ses invariants à la construction et lève InvalidArgumentException en cas de critère invalide. Cette première étape ne dépend pas du composant Validator ; la traduction des erreurs vers le protocole MCP et les éventuelles contraintes Symfony à la frontière seront traitées lors de l'exposition du Tool. Les années 1000 à 9998 sont acceptées pour rester dans la plage DATETIME MySQL et permettre la borne supérieure exclusive de l'année suivante. Une recherche sans filtre est possible et bornée.

Les résultats sont triés du plus récent au plus ancien, puis par titre et identifiant croissants. La méthode retourne des entités Book, pas des données MCP. La jointure de filtrage n'est pas un fetch join de collection : DISTINCT et la limite s'appliquent aux livres. Lors de la future projection des catégories, surveiller les requêtes supplémentaires et éviter le N+1 si nécessaire.

## Exemples

```php
$books = $repository->search(new BookSearchCriteria(
    author: 'Stephen King',
    category: 'Polar',
    yearFrom: 2010,
    limit: 10,
));
```

Catalogue de référence : Holly puis Mr Mercedes. Aucun changement de schéma ni de méthode existante.

## Validation

```bash
php bin/phpunit tests/Unit/DTO/BookSearchCriteriaTest.php
```

Les tests d'intégration utilisent Foundry et ResetDatabase : configurer au préalable une **base de test dédiée et jetable** via .env.test.local. La configuration Doctrine ajoute le suffixe _test (et éventuellement TEST_TOKEN). Vérifier que la base résolue est bien celle de test ; ResetDatabase peut supprimer et recréer son schéma. Ne jamais utiliser la base du catalogue de développement ou de production.

```bash
php bin/console --env=test doctrine:database:create --if-not-exists
php bin/phpunit tests/Integration/Repository/BookRepositorySearchTest.php
php bin/phpunit
php bin/console lint:container
```

Les tests d'intégration créent leurs propres livres et catégories ; ils ne chargent pas AppFixtures et ne supposent aucun identifiant fixe. Ils couvrent les filtres, les dates de début/fin, les doublons de jointure, la limite, le tri, les métacaractères LIKE et l'absence de résultats. Les tests sont à exécuter sur l'environnement local avant merge.
