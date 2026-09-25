
# Invoice Parser

Ce projet est une application Symfony qui permet de parser des fichiers de type JSON et CSV contenant des informations sur des factures. Les données extraites sont ensuite mises à jour dans la base de données via des requêtes SQL.

## Prérequis

- Docker
- Docker Compose

## Installation

1. Clone le projet dans ton répertoire local.

   ```bash
   git clone https://github.com/ton-repository/invoice-parser.git
   cd invoice-parser
   ```

2. Construis et lance les containers Docker.

   ```bash
   docker compose up --build -d 
   ```

   Cela créera les containers pour l'application Symfony et la base de données PostgreSQL.

3. Installe les dépendances PHP via Composer.

   ```bash
   docker compose exec app composer install
   ```

4. Créer la base de données et exécute les migrations.

   ```bash
   docker compose exec app php bin/console doctrine:migrations:migrate
   ```

## Lancer l'application

### 1. Exécuter la commande de parsing

Pour parser les fichiers de factures (`json` ou `csv`), exécute la commande suivante :

   ```bash
  docker compose exec app php -dxdebug.start_with_request=yes bin/console app:parse
   ```

Sans argument, la commande traite `data/invoices.json` et `data/invoices.csv`. On peut aussi lui passer les fichiers à traiter :

   ```bash
  docker compose run --rm app php bin/console app:parse chemin/vers/factures.json autre/fichier.csv
   ```

Pour chaque fichier, la commande extrait les factures, puis met à jour le montant des factures existantes portant le même nom. Un fichier invalide est entièrement ignoré (aucune écriture en base), une erreur est affichée avec la ligne concernée et la commande se termine en échec. Les noms introuvables en base sont listés.

### Architecture

- **Extraction** (`src/Parser`) : une stratégie par format implémente `InvoiceFileParserInterface` (`supports()` / `parse()` qui retourne des `Invoice`). `InvoiceFileParserResolver` choisit la stratégie selon le fichier. Les valeurs brutes sont validées et normalisées par `InvoiceFactory`.
- **Mise à jour en base** (`src/Service/InvoiceUpdater`) : charge les factures existantes en une requête, met à jour leur montant via l'EntityManager (`UPDATE ... WHERE id = ?`) dans une transaction.

**Ajouter un format** : créer une classe qui implémente `InvoiceFileParserInterface` dans `src/`. Elle est enregistrée automatiquement, aucune autre modification n'est nécessaire.

### 2. Lancer les tests unitaires

Pour vérifier le bon fonctionnement de l'application, tu peux exécuter les tests unitaires via PHPUnit. Pour cela, utilise la commande suivante :

   ```bash
  docker compose exec app php vendor/bin/phpunit
   ```

Pour générer la couverture de code (Xdebug est inclus dans l'image) :

   ```bash
  docker-compose exec app php vendor/bin/phpunit --coverage-text
   ```

### 3. Déboguer avec Xdebug

Xdebug est installé dans l'image (`XDEBUG_MODE=debug,coverage` par défaut, modifiable via la variable d'environnement `XDEBUG_MODE`, par exemple `XDEBUG_MODE=off` pour le désactiver). Le débogage démarre uniquement sur déclenchement et se connecte à l'IDE de l'hôte sur le port `9003`.

Dans PhpStorm : créer un serveur nommé `invoice-parser` (mapping `.` → `/var/www/html`), activer l'écoute des connexions de débogage, puis :

   ```bash
  docker-compose run --rm -e XDEBUG_TRIGGER=1 app php bin/console app:parse
   ```
