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

Dans .env.dev.local, utiliser DATABASE_URL="mysql://mcp_dev:PASSWORD@127.0.0.1:3307/mcp_cda?serverVersion=8.4.13&charset=utf8mb4". Dans .env.test.local, utiliser DATABASE_URL="mysql://mcp_test:PASSWORD@127.0.0.1:3308/mcp_cda?serverVersion=8.4.13&charset=utf8mb4". Remplacer PASSWORD par le mot de passe correspondant encodé pour une URL et adapter serverVersion à la version réelle de MySQL. Doctrine ajoute _test en environnement test ; la base effective est mcp_cda_test. Ne pas configurer un TEST_TOKEN supplémentaire sans prévoir les droits correspondants. Le compte créé par l'image dispose des droits sur sa base, y compris création/suppression de celle-ci pour Foundry. Les deux comptes ne partagent pas le même serveur.

Suivre installation.md pour Composer, clés JWT, migrations, fixtures et tests. Si nécessaire, MAILER_DSN=smtp://127.0.0.1:1025 dans .env.dev.local ; interface Mailpit http://127.0.0.1:8025. Le transport Messenger asynchrone nécessite un worker pour distribuer les messages.

Vérifier docker compose ps : les publications doivent afficher 127.0.0.1, jamais 0.0.0.0 ou ::. Vérifier la connexion réelle et le schéma avec doctrine:schema:validate, puis les 50 livres et 11 catégories, et la suite PHPUnit. Ne pas exposer Docker ni MCP au réseau.

Arrêt sans suppression des données :

~~~bash
docker compose --env-file .env.docker.local down
~~~

Ne pas utiliser down -v sur des données à conserver. Les nouveaux volumes MySQL ne réutilisent pas le volume PostgreSQL historique ; aucune migration de données PostgreSQL n'est prévue. Les mots de passe d'initialisation MySQL ne changent pas automatiquement sur un volume déjà initialisé.

## Diagnostic des connexions et des volumes persistants

Le healthcheck mysqladmin ping confirme que le serveur répond, pas que les comptes applicatifs peuvent s'authentifier. En cas d'erreur 1045, vérifier d'abord le fichier d'environnement Symfony réellement chargé (debug:dotenv DATABASE_URL ; ne pas partager sa sortie sans masquer les secrets), le compte dédié, le port et l'encodage URL du mot de passe.

Tester ensuite directement dans le conteneur, sans afficher le mot de passe :

~~~bash
docker compose --env-file .env.docker.local exec database_test \
  sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h 127.0.0.1 -u mcp_test -D mcp_cda_test -e "SELECT DATABASE(), VERSION(), CURRENT_USER();"'
docker compose --env-file .env.docker.local exec database \
  sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h 127.0.0.1 -u mcp_dev -D mcp_cda -e "SELECT DATABASE(), VERSION(), CURRENT_USER();"'
~~~

Consulter les logs du service concerné. Si le compte applicatif et le compte root échouent avec les mots de passe injectés et que les logs ne montrent pas d'initialisation, un volume déjà initialisé avec d'autres identifiants est une cause probable. Préférer une récupération ou une rotation des identifiants si des données doivent être conservées.

Pour une instance de laboratoire jetable uniquement, identifier le volume exact avec docker volume ls et vérifier son rattachement au conteneur avec docker inspect (section Mounts). Exemple pour TEST, avec le nom de projet utilisé lors de la validation :

~~~bash
docker compose --env-file .env.docker.local stop database_test
docker compose --env-file .env.docker.local rm -f database_test
docker volume rm mcp_experimentation_cda_mysql_test_data
docker compose --env-file .env.docker.local up -d --wait database_test
~~~

**La suppression du volume est irréversible.** Sauvegarder les données utiles auparavant. Pour DEV, utiliser le service database et son volume mysql_dev_data identifié localement ; ne jamais supprimer les deux volumes par défaut. Ne pas utiliser down -v pour corriger un seul service. Rejouer les tests d'authentification après initialisation.

Contrôler ensuite les connexions Symfony et les droits, en conservant les fichiers natifs locaux et les autres variables APP_SECRET/JWT_PASSPHRASE :

~~~bash
php bin/console dbal:run-sql "SELECT DATABASE(), VERSION(), CURRENT_USER()"
php bin/console dbal:run-sql --force-fetch "SHOW GRANTS"
php bin/console --env=test dbal:run-sql "SELECT DATABASE(), VERSION(), CURRENT_USER()"
php bin/console --env=test dbal:run-sql --force-fetch "SHOW GRANTS"
~~~

Attendu : mcp_dev@% sur mcp_cda et mcp_test@% sur mcp_cda_test, chacun avec USAGE global et ALL PRIVILEGES limité à sa base (underscores échappés dans SHOW GRANTS). Aucun droit global d'administration. Vérifier les cibles avant migrations, fixtures ou ResetDatabase. Après PHPUnit, vérifier que les 50 livres et 11 catégories de DEV sont toujours présents.

## Validation de référence — PR #10

Validation manuelle sur Windows / Git Bash, Kiri 0.2.2 (API serveur 1.47), client Docker 29.8.0, Compose 5.6.1, MySQL 8.4.13 et Mailpit v1.27 : trois conteneurs healthy, publications 127.0.0.1 uniquement selon Compose. Une réinitialisation ciblée de chacun des deux volumes jetables a résolu les erreurs 1045 ; connexions internes et Symfony, droits SQL, migrations et fixtures conformes. Suite PHPUnit réussie avec MySQL Docker et catalogue DEV inchangé (50 livres, 11 catégories). MCP Inspector conforme et statuts HTTP 200 / 403 / 403 confirmés par le mainteneur. PHP reste natif sur le poste. La distribution effective des courriels Mailpit, l'accessibilité depuis un autre poste et un déploiement public n'ont pas été testés.
