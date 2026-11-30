# Limitation des tentatives de connexion JWT

Le firewall login utilise login_throttling natif de Symfony, 5 tentatives par minute pour le couple identifiant/IP, et un plafond global par IP géré par Symfony. Le cache du limiteur doit persister entre les requêtes. Le secret APP_SECRET local doit être non vide. Ce mécanisme ne limite pas les appels MCP ni les autres endpoints API.

Le composant symfony/rate-limiter 8.1.12 est désormais verrouillé. Installer depuis le verrou et vérifier :

~~~bash
composer install
composer validate --strict
php bin/console lint:container
php bin/phpunit tests/Security/LoginThrottlingTest.php
php bin/phpunit
~~~

Ne pas lancer composer update global pour installer le projet. Le test utilise un compte fictif et de vrais appels JSON login sur la base de test jetable. Les cinq premiers échecs retournent 401 ; le suivant doit signaler la limitation. Lexik peut conserver 401 au lieu de 429 : le test contrôle le message de blocage. Une autre IP dispose de son propre quota. Ne pas désactiver la limitation dans l'environnement de test. Vérifier que les tests n'utilisent jamais la base de développement. Aucun test de signature JWT réussi n'est ajouté par ce scénario.

La limitation ne protège pas de toutes les attaques distribuées et n'est pas une garantie de disponibilité. En production, prévoir un cache partagé adapté et configurer correctement les proxies de confiance. Le serveur MCP reste local.

## Validation PR #10

PHP 8.5.12, PHPUnit 13.4.8 : test ciblé réussi (1 test, 14 assertions), suite complète native réussie (107 tests, 360 assertions). Suite également confirmée sur MySQL Docker. Les tests ne couvrent pas encore l'épuisement du quota global IP, l'expiration de la fenêtre ni un login JWT réussi.
