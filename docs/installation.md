# Installation depuis un clone vierge

## Prérequis

PHP 8.5 (version de référence validée localement : 8.5.12), Composer 2, Git, Symfony CLI, OpenSSL, MySQL 8.4 ou PostgreSQL compatible avec le verrou et les extensions PHP. Activer notamment ctype, iconv, mbstring, intl, openssl, pdo_mysql ou pdo_pgsql, dom, xml, xmlwriter et tokenizer selon les exigences de Composer. Node.js/npm sont nécessaires seulement pour MCP Inspector. PHP 8.4 n'est pas annoncé comme validé : les exigences des dépendances verrouillées doivent d'abord être vérifiées.

## 1. Cloner le projet

~~~bash
git clone https://github.com/evaluationWeb/experimentation_mcp_cda.git
cd experimentation_mcp_cda
~~~

Pendant la validation de la PR, sélectionner la branche chore/project-reproducibility avant l'installation.

## 2. Variables d'environnement

Créer .env.dev.local (ignoré par Git) ; exemple MySQL avec identifiants fictifs à remplacer :

~~~dotenv
DATABASE_URL="mysql://app:change-me@127.0.0.1:3306/mcp_cda?serverVersion=8.4.3&charset=utf8mb4"
APP_SECRET=replace-with-local-random-secret
JWT_PASSPHRASE=replace-with-local-passphrase
~~~

Encoder les caractères réservés des identifiants dans l'URL. Ne jamais committer les valeurs réelles. Les chemins des clés JWT et l'origine CORS locale ont des valeurs par défaut dans .env. Créer une base et un compte SQL dédiés au laboratoire, avec les permissions nécessaires aux migrations.

Créer .env.test.local séparément :

~~~dotenv
DATABASE_URL="mysql://app_test:change-me@127.0.0.1:3306/mcp_cda_validation?serverVersion=8.4.3&charset=utf8mb4"
JWT_PASSPHRASE=replace-with-local-passphrase
~~~

Doctrine ajoute automatiquement le suffixe _test (et éventuellement TEST_TOKEN), soit mcp_cda_validation_test dans cet exemple. Le compte SQL de test ne doit avoir aucun droit sur la base de développement ou de production. Foundry ResetDatabase peut supprimer et recréer le schéma. Les tests JWT actuels simulent le décodage ; la passphrase doit correspondre aux clés locales pour toute utilisation réelle.

## 3. Dépendances

Après finalisation de la PR, la seule commande nécessaire est :

~~~bash
composer install
composer validate --strict
composer check-platform-reqs
~~~

Ne pas exécuter composer update pour installer le projet pédagogique. Voir la section de finalisation ci-dessous si les dépendances MCP ne sont pas encore verrouillées.

## 4. Clés JWT

~~~bash
php bin/console lexik:jwt:generate-keypair --skip-if-exists
~~~

Les fichiers PEM sont ignorés par Git. Ne pas écraser les clés existantes, ne pas partager la clé privée. La configuration utilise la passphrase locale.

## 5. Base et fixtures

~~~bash
php bin/console doctrine:database:create --if-not-exists
php bin/console make:migration
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:schema:validate
php bin/console doctrine:fixtures:load --no-interaction
~~~

Cette procédure historique génère une migration locale sur une base vierge, car les migrations ne sont pas encore versionnées dans le dépôt. Elle est réservée à une base de développement vide. Le chargement de fixtures purge les données existantes. Pour finaliser la reproductibilité, versionner une migration initiale générée sur une base vide (voir ci-dessous). Une fois cette migration versionnée, supprimer make:migration de la procédure d'installation.

## 6. Tests et contrôles

~~~bash
php bin/console --env=test doctrine:database:create --if-not-exists
php bin/console lint:yaml config/
php bin/console lint:container
php bin/console debug:config mcp
php bin/console debug:router
php bin/console debug:mcp
php bin/phpunit
~~~

Référence avant cette PR : 106 tests et 346 assertions. Le transport doit être Streamable HTTP uniquement ; seuls list_categories et search_books doivent être exposés. Vérifier la configuration Host/Origin et rejouer les appels Inspector documentés dans mcp-security.md.

## 7. Démarrage

~~~bash
symfony server:start --no-tls
~~~

Vérifier que le serveur écoute exclusivement sur la boucle locale, sans tunnel ni partage réseau. Utiliser http://127.0.0.1:8000/mcp (adapter au port annoncé). Ne pas exposer l'API ou le serveur MCP publiquement.

## Finalisation de la PR (mainteneur uniquement)

Le dépôt ne contenait pas les dépendances MCP ni les recettes Flex de l'installation validée. Sur le poste de référence, sauvegarder les modifications locales et vérifier git status avant de changer de branche. Utiliser les fichiers réellement générés par Composer/Flex ; ne pas recopier le contenu de vendor, ni fabriquer le lock.

Si le bundle est déjà installé localement, contrôler composer show symfony/mcp-bundle, composer show mcp/sdk, composer show nyholm/psr7 et comparer les fichiers locaux. Sinon installer :

~~~bash
composer require symfony/mcp-bundle:0.15.0 mcp/sdk:0.9.0 nyholm/psr7:^1.8
~~~

Conserver la version du SDK validée. Adapter la configuration Flex selon mcp-installation.md, conserver un seul import de routes MCP, puis vérifier les trois tests HTTP Host/Origin et les appels Inspector. Si le lock existant nécessite une résolution différente, examiner les changements avant validation. Versionner composer.json, composer.lock, symfony.lock, config/bundles.php, config/packages/mcp.yaml et le fichier de routes MCP réellement utilisé.

Pour la migration initiale, utiliser une nouvelle base de développement vide (ne pas réutiliser celle contenant les fixtures). Générer make:migration, inspecter le SQL et le tester par doctrine:migrations:migrate. Retirer migrations/ de .gitignore et versionner uniquement la migration initiale validée, pas l'historique local expérimental. Adapter ensuite la section 5 de cette procédure. Les bases déjà existantes nécessiteront une stratégie de baselining distincte ; ne pas appliquer aveuglément une migration de création.

Ne pas merger avant d'avoir exécuté composer install et les contrôles ci-dessus dans un second clone propre, avec les fichiers versionnés uniquement et les secrets locaux recréés. Aucune clé PEM ni fichier .env.*.local ne doit être ajouté au commit.
