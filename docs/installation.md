# Installation depuis un clone vierge

## Prérequis

PHP 8.5 (version de référence validée localement : 8.5.12), Composer 2, Git, Symfony CLI, OpenSSL, MySQL 8.4 (SGBD de référence ; la migration initiale utilise du SQL MySQL). Activer notamment ctype, iconv, mbstring, intl, openssl, fileinfo, pdo_mysql, dom, xml, xmlwriter et tokenizer selon les exigences de Composer. Node.js/npm sont nécessaires seulement pour MCP Inspector. PHP 8.4 n'est pas annoncé comme validé : les exigences des dépendances verrouillées doivent d'abord être vérifiées.

## 1. Cloner le projet

~~~bash
git clone --branch pedagogie/starter --single-branch https://github.com/evaluationWeb/experimentation_mcp_cda.git
cd experimentation_mcp_cda
~~~

Utiliser un dossier et des bases distincts de l'installation existante. MySQL peut être installé localement ou démarré avec [Docker](docker.md).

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

Installer les versions verrouillées :

~~~bash
composer install
composer validate --strict
composer check-platform-reqs
composer audit --locked
composer audit --locked --no-dev
~~~

Ne pas exécuter composer update pour installer le projet pédagogique. Le verrou contient symfony/mcp-bundle 0.15.0, mcp/sdk 0.9.0 et nyholm/psr7 1.8.3.

## 4. Clés JWT

~~~bash
php bin/console lexik:jwt:generate-keypair --skip-if-exists
~~~

Les fichiers PEM sont ignorés par Git. Ne pas écraser les clés existantes, ne pas partager la clé privée. La configuration utilise la passphrase locale.

### Alternative sous Windows (Git Bash)

Lors de la validation, la commande Lexik a échoué dans openssl_pkey_new avec une erreur de chargement de la section v3_ca du fichier openssl.cnf utilisé par PHP. La génération manuelle suivante a fonctionné. Utiliser uniquement sur une installation sans paire de clés existante ; ne pas écraser une clé déjà utilisée.

~~~bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
openssl pkey -in config/jwt/private.pem -check -noout
openssl pkey -pubin -in config/jwt/public.pem -noout
git check-ignore config/jwt/private.pem config/jwt/public.pem
~~~

Saisir la même passphrase que JWT_PASSPHRASE dans les fichiers locaux. Les clés doivent être ignorées par Git. Si la commande échoue également, vérifier la configuration OpenSSL locale plutôt que désactiver les protections.

## 5. Base et fixtures

~~~bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:schema:validate
php bin/console doctrine:fixtures:load --no-interaction
~~~

La migration initiale Version20261130101629 est versionnée. Ne pas générer une nouvelle migration pour une installation vierge. Le chargement de fixtures purge les données existantes : utiliser exclusivement une base de laboratoire vide. Pour une base existante, contrôler le schéma et l'historique des migrations avant toute opération ; ne pas appliquer aveuglément une migration de création.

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

Sur le starter, la suite du socle et le test ping doivent réussir. Seul ping est exposé initialement en Streamable HTTP ; list_categories et search_books seront développés pendant les TP.

## 7. Démarrage

~~~bash
symfony server:start --no-tls
~~~

Vérifier que le serveur écoute exclusivement sur la boucle locale, sans tunnel ni partage réseau. Utiliser http://127.0.0.1:8000/mcp (adapter au port annoncé). Ne pas exposer l'API ou le serveur MCP publiquement.

## Validation de la reproductibilité (mainteneur)

Les résultats historiques ci-dessous concernent la solution complète, pas le nombre de tests du starter.

Exécuter cette procédure dans un second clone propre, sans copier vendor, var, les migrations locales ni les clés JWT de l'installation existante. Créer des bases dédiées et de nouveaux fichiers locaux. Vérifier 50 livres et 11 catégories, la réussite de la suite du starter, et les contrôles HTTP décrits dans mcp-security.md. Rejouer cette validation après toute modification des dépendances ou de l'installation. Aucune clé PEM ni fichier .env.*.local ne doit être ajouté au commit.

### Résultat de référence — 30 novembre 2026

Validation manuelle sur Windows / Git Bash, PHP 8.5.12, PHPUnit 13.4.8 : 165 packages installés depuis le verrou (0 mise à jour, 0 suppression), auto-scripts Symfony réussis, validation Composer stricte et prérequis de plateforme réussis. Clés JWT générées manuellement après l'erreur OpenSSL PHP. Migration initiale appliquée sur une nouvelle base MySQL, mapping et schéma synchronisés, 50 livres et 11 catégories. PHPUnit : 106 tests, 346 assertions, 23,388 s, 102 Mo (mesures locales indicatives). Appels MCP Inspector conformes ; contrôles HTTP : 200 / 403 / 403. Ces résultats ne constituent pas une validation de PHP 8.4, de Docker ou d'un déploiement public.

### Actualisation de sécurité — PR #10

Le mainteneur a signalé 26 avis concernant 11 packages (Symfony et Twig). Mise à jour ciblée de 40 packages Symfony/Twig, composants Symfony corrigés en 8.1.12/8.1.13 et Twig verrouillé en 3.31.1. RateLimiter 8.1.12 ajouté ; MCP bundle 0.15.0 et SDK 0.9.0 inchangés. Les deux audits Composer (avec et sans dépendances de développement) ne signalent plus de vulnérabilité connue au moment du contrôle. Validation stricte, prérequis, auto-scripts, 32 fichiers YAML, conteneur et découverte MCP réussis. Suite native : 107 tests, 360 assertions. Voir docker.md pour la validation MySQL conteneurisé. La compatibilité PHP 8.4 et le déploiement public restent non validés.
