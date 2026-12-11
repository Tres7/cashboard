# Cashboard

Cashboard est une application de gestion de budget personnel et partagé. Son API Symfony permet de gérer les comptes utilisateurs, les ressources et leurs catégories.

## Docker Compose

Depuis la racine du projet :

```bash
docker compose up -d --build
```

Le conteneur installe les dépendances, génère les clés JWT et applique les migrations au démarrage.

## Dev Container

Avec Docker et l’extension Dev Containers de VS Code, ouvrez le projet via **Dev Containers: Reopen in Container**. Dans le terminal du conteneur, à la racine du projet :

```bash
cd back
composer install
php bin/console lexik:jwt:generate-keypair --skip-if-exists
php bin/console doctrine:migrations:migrate --no-interaction
symfony server:start --no-tls --port=8000
```

L’API est disponible sur [localhost:8000](http://localhost:8000) et Swagger UI sur [localhost:8000/docs](http://localhost:8000/docs).

## Tests

```bash
docker compose exec --user vscode app vendor/bin/phpunit
```

Dans le devcontainer, depuis `back/` :

```bash
vendor/bin/phpunit
```

Dans Bruno, ouvrez la [collection Cashboard](docs/api_testing/Cashboard) et renseignez `email` et `password` dans l’environnement **Local**. Exécutez **Register** si nécessaire, puis **Login** et le dossier **Categories**. Lancez les requêtes **Account maintenance** individuellement sur un compte de test.
