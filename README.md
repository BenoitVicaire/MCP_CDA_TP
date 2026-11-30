### instructions 

### Récupérer le projet 
Cloner ou forker le projet https://github.com/evaluationWeb/experimentation_mcp_cda.git

### 1 Créer les 2 clés private et public (Token JWT)
```sh
mkdir config/jwt

openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096

openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

### 2 Ajouter la configuration de la base de données `.env` et `env.dev`
```dotenv
# Ajouter dans .env
DATABASE_URL=
```

```dotenv
# Ajouter dans .env.dev
# remplacer par votre configuration personnelle 
DATABASE_URL="mysql://!changeme!:!changeme!@127.0.0.1:3306/mcp_experimentation?serverVersion=8.4.3&charset=utf8mb4"
```

### 3 Ajouter l'entrée CORS_ALLOW_ORIGIN dans `.env` et `.env.dev`
```dotenv
# personnaliser avec vos valeurs en local
CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'
```

### 4 Ajouter les entrées pour le token JWT dans `.env` et `.env.dev`
```dotenv
# fichier .env
JWT_SECRET_KEY=
JWT_PUBLIC_KEY=
JWT_PASSPHRASE=
```

```dotenv
# fichier .env.dev
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=votre_passphrase
```

### 5 installer les dépendances
```sh
composer install 
```

### 6 Créer la base de données et migrer la strcuture
```shell
php bin/console d:d:c
php bin/console make:migration
php bin/console d:m:m
```

### 7 Appliquer les fixtures 
```sh
php bin/console d:f:l
```

### 8 Initialiser le serveur MCP (expérimentation)

Voir [la procédure MCP et les tests](docs/mcp-installation.md).
