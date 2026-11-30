# MySQL et Mailpit avec Docker — laboratoire local

PHP/Symfony reste exécuté sur le poste. Docker est facultatif. MySQL 8.4 utilise deux instances et volumes distincts, avec des comptes séparés. Les ports hôtes sont liés à 127.0.0.1 uniquement. Les ports MySQL 3307 et 3308 évitent le conflit avec MySQL natif 3306. Mailpit est réservé au laboratoire, sans configuration d'acceptation arbitraire des authentifications SMTP. Les tags d'images restent des tags de version et non des digests immuables.

Créer .env.docker.local (ignoré par Git) avec quatre mots de passe locaux distincts, non vides et forts :

~~~dotenv
MYSQL_ROOT_PASSWORD=replace-dev-root
MYSQL_DEV_PASSWORD=replace-dev-password
MYSQL_TEST_ROOT_PASSWORD=replace-test-root
MYSQL_TEST_PASSWORD=replace-test-password
~~~

Remplacer toutes les valeurs d'exemple. Ne jamais utiliser un compte root dans Symfony. Ne pas publier la sortie de compose config, car elle contient les secrets interpolés.

~~~bash
docker compose --env-file .env.docker.local config --quiet
docker compose --env-file .env.docker.local up -d --wait
docker compose --env-file .env.docker.local ps
~~~

Dans .env.dev.local, utiliser DATABASE_URL="mysql://mcp_dev:PASSWORD@127.0.0.1:3307/mcp_cda?serverVersion=8.4.3&charset=utf8mb4". Dans .env.test.local, utiliser DATABASE_URL="mysql://mcp_test:PASSWORD@127.0.0.1:3308/mcp_cda?serverVersion=8.4.3&charset=utf8mb4". Remplacer PASSWORD par le mot de passe correspondant encodé pour une URL et adapter serverVersion à la version réelle de MySQL. Doctrine ajoute _test en environnement test ; la base effective est mcp_cda_test. Ne pas configurer un TEST_TOKEN supplémentaire sans prévoir les droits correspondants. Le compte créé par l'image dispose des droits sur sa base, y compris création/suppression de celle-ci pour Foundry. Les deux comptes ne partagent pas le même serveur.

Suivre installation.md pour Composer, clés JWT, migrations, fixtures et tests. Si nécessaire, MAILER_DSN=smtp://127.0.0.1:1025 dans .env.dev.local ; interface Mailpit http://127.0.0.1:8025. Le transport Messenger asynchrone nécessite un worker pour distribuer les messages.

Vérifier docker compose ps : les publications doivent afficher 127.0.0.1, jamais 0.0.0.0 ou ::. Vérifier la connexion réelle et le schéma avec doctrine:schema:validate, puis les 50 livres et 11 catégories, et la suite PHPUnit. Ne pas exposer Docker ni MCP au réseau.

Arrêt sans suppression des données :

~~~bash
docker compose --env-file .env.docker.local down
~~~

Ne pas utiliser down -v sur des données à conserver. Les nouveaux volumes MySQL ne réutilisent pas le volume PostgreSQL historique ; aucune migration de données PostgreSQL n'est prévue. Les mots de passe d'initialisation MySQL ne changent pas automatiquement sur un volume déjà initialisé.
