# Catalogue de livres — expérimentation MCP CDA

Projet pédagogique Symfony 8.1 / API Platform 5, avec deux Tools MCP en lecture seule (`list_categories` et `search_books`). Usage local uniquement ; aucune exposition publique du serveur MCP.

## Installation

Suivre [la procédure depuis un clone vierge](docs/installation.md) : prérequis, variables locales, dépendances Composer, clés JWT, base dédiée, fixtures et tests.

- [Installation et utilisation MCP](docs/mcp-installation.md)
- [Contrats et sécurité MCP](docs/mcp-security.md)
- [Recherche multicritère et tests Doctrine](docs/book-search.md)
- [Sécurité REST](docs/rest-security.md)
- [Catalogue de fixtures](docs/fixtures-mcp.md)

Le catalogue de référence contient 50 livres et 11 catégories. Ne jamais charger les fixtures ni lancer ResetDatabase sur une base de production.

Les dépendances MCP, les recettes Flex et la migration initiale MySQL sont versionnées. MySQL 8.4 est le SGBD de référence ; [Docker MySQL et Mailpit](docs/docker.md) est une alternative facultative à l'installation native.

- [Limitation des tentatives de connexion JWT](docs/login-throttling.md)

## Intégration continue

- [Pipeline GitHub Actions et contrôles de sécurité](docs/ci.md)
