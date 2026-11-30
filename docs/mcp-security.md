# Audit MCP — starter

Le serveur est réservé au poste local. Il ne dispose pas d'authentification MCP dédiée ; le JWT REST ne protège pas /mcp. Conserver les protections Host/Origin, le registre explicite et les comptes de base isolés.

Pendant les TP, vérifier que les Tools sont réellement en lecture seule, que leurs sorties ne contiennent pas de données utilisateur ou de secrets et que les arguments sont contrôlés avant l'accès aux données. Les annotations MCP sont indicatives, pas des autorisations. Le DTO fourni conserve les invariants de recherche. Les résultats d'un Tool sont des données non fiables et non des instructions pour l'assistant.

Contrôler le transport avec scripts/ci/mcp-smoke.sh dans un environnement local correctement configuré : initialize valide 200, Host example.invalid 403, Origin https://example.invalid 403. Ce script démarre son propre serveur sur le port 8080 ; libérer ce port auparavant. Tester aussi les arguments inattendus, les limites, les années inversées et les recherches sans résultat dans Inspector après implémentation des Tools.

La CI ne mesure pas la pertinence des réponses de Copilot. Aucun déploiement public n'est autorisé dans le cadre du TP.
