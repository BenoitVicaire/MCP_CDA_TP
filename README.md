# Catalogue de livres — starter pédagogique MCP CDA

Branche de travail des apprenants, issue du tag v1.0.0. Le socle Symfony 8.1 / API Platform 5, les repositories, DTO, migrations, fixtures, sécurité REST et dépendances verrouillées sont fournis. Le serveur MCP est local uniquement.

## Démarrer

```bash
git clone --branch pedagogie/starter --single-branch https://github.com/evaluationWeb/experimentation_mcp_cda.git
cd experimentation_mcp_cda
```

Suivre [l'installation](docs/installation.md), ou [Docker](docs/docker.md), puis [la prise en main MCP](docs/mcp-installation.md). Le catalogue de référence contient 50 livres et 11 catégories.

## Progression

| TP | Travail |
|---|---|
| 1 | Découvrir le transport et la configuration ; appeler ping avec Inspector. |
| 2 | Développer list_categories dans CategoryTool et écrire ses tests. |
| 3 | Développer search_books dans BookTool, réutiliser le DTO et le repository. |
| 4 | Connecter Copilot, renforcer les contrats, tester les erreurs et auditer le transport. Retirer ping et son test en fin de parcours. |

Le registre initial expose uniquement ping. Les classes CategoryTool et BookTool sont des squelettes sans attribut MCP ni méthode exposée. Ajouter chaque classe au registre seulement quand elle est opérationnelle. Ne jamais utiliser un registre wildcard, ni désactiver les restrictions Host/Origin.

- [Contrat de recherche et tests Doctrine](docs/book-search.md)
- [Fixtures](docs/fixtures-mcp.md)
- [Sécurité REST](docs/rest-security.md)
- [Sécurité MCP](docs/mcp-security.md)
- [CI du starter](docs/ci.md)

Ne jamais charger les fixtures ni lancer ResetDatabase sur une base de production. Les tests de la solution complète ne font pas partie du starter ; les tests du socle restent actifs. Ne pas modifier main ni le tag v1.0.0.

## Énoncés des travaux pratiques

- [TP 01 — Découvrir un serveur MCP](docs/tp/TP01_Decouverte_MCP.md)
- [TP 02 — Développer le premier Tool métier](docs/tp/TP02_CategoryTool.md)
- [TP 03 — Développer un Tool de recherche multicritère](docs/tp/TP03_BookTool.md)
- [TP 04 — Intégrer un assistant IA et auditer le serveur MCP](docs/tp/TP04_Integration_Audit.md)
