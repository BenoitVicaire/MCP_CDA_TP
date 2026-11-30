# Limitation des tentatives de connexion JWT

Le firewall login utilise login_throttling natif de Symfony, 5 tentatives par minute pour le couple identifiant/IP, et un plafond global par IP géré par Symfony. Le cache du limiteur doit persister entre les requêtes. Le secret APP_SECRET local doit être non vide. Ce mécanisme ne limite pas les appels MCP ni les autres endpoints API.

Avant validation de la PR, installer et verrouiller le composant manquant avec Composer sur le poste de référence :

~~~bash
composer require symfony/rate-limiter:"8.1.*" --no-scripts
composer validate --strict
composer run-script auto-scripts
php bin/console lint:container
php bin/phpunit tests/Security/LoginThrottlingTest.php
php bin/phpunit
~~~

Versionner les fichiers Composer et Flex générés, sans secrets. Ne pas lancer composer update global. Le test utilise un compte fictif et de vrais appels JSON login sur la base de test jetable. Les cinq premiers échecs retournent 401 ; le suivant doit signaler la limitation. Lexik peut conserver 401 au lieu de 429 : le test contrôle le message de blocage. Une autre IP dispose de son propre quota. Ne pas désactiver la limitation dans l'environnement de test. Vérifier que les tests n'utilisent jamais la base de développement. Aucun test de signature JWT réussi n'est ajouté par ce scénario.

La limitation ne protège pas de toutes les attaques distribuées et n'est pas une garantie de disponibilité. En production, prévoir un cache partagé adapté et configurer correctement les proxies de confiance. Le serveur MCP reste local.
