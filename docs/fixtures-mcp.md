# Catalogue de référence MCP

## Installation (développement uniquement)

La résolution Composer et les recettes Flex doivent être exécutées avant validation de cette PR :

```bash
composer require --dev doctrine/doctrine-fixtures-bundle:^4.3 zenstruck/foundry:^2.16
```

Conserver les fichiers de configuration et les fixtures de cette branche si Flex propose de les remplacer. Committer les changements de composer.json, composer.lock, symfony.lock et config/bundles.php. Ne pas recopier le lock complet du projet Web.

Utiliser une base locale dédiée à cette expérimentation dans .env.local (pas la base partagée avec le projet Web). Créer la base et appliquer les migrations disponibles ; si aucune migration initiale n'existe, la générer et la vérifier avant application.

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --env=dev
php bin/console lint:container
php bin/phpunit
```

**Attention :** doctrine:fixtures:load purge les données existantes par défaut. Ne jamais utiliser cette commande sur une base partagée ou de production. Ne pas utiliser --append pour ce catalogue.

## Données de référence

11 catégories et 50 livres. Les années correspondent conventionnellement aux premières publications (les titres sont présentés en français) ; le 1er janvier est une date technique, non une date historique exacte. Les résumés sont descriptifs et synthétiques, sans données personnelles. Aucun utilisateur n'est créé.

Exemples de résultats attendus :

- Isaac Asimov : 5 livres.
- Stephen King : 8 livres.
- Stephen King, à partir de 2011 inclus : 5 livres.
- Stephen King, Polar : 2 livres.
- Victor Hugo : 3 livres.
- Auteur inexistant : aucun livre.

Les identifiants générés ne constituent pas une référence stable ; vérifier les titres et les critères.

Les factories servent aussi aux tests : les valeurs aléatoires par défaut peuvent être remplacées explicitement. Les fixtures de référence ne dépendent pas du hasard.

## Validation avant merge

- Résolution Composer et recettes Flex, avec verrouillage des dépendances.
- Chargement sur une base dédiée.
- Vérification des 11 catégories, 50 ouvrages et relations.
- Vérification des tests existants et du conteneur en dev/test/prod (sans dépendances dev en prod).
- Aucun changement des entités ni des opérations API.
