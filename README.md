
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
   docker-compose up --build -d 
   ```

   Cela créera les containers pour l'application Symfony et la base de données PostgreSQL.

3. Installe les dépendances PHP via Composer.

   ```bash
   docker-compose exec app composer install
   ```

4. Créer la base de données et exécute les migrations.

   ```bash
   docker-compose exec app php bin/console doctrine:migrations:migrate
   ```

## Lancer l'application

### 1. Exécuter la commande de parsing

Pour parser les fichiers de factures (`json` ou `csv`), exécute la commande suivante :

   ```bash
  docker-compose run --rm app php bin/console app:parse
   ```

Cette commande va charger et parser les fichiers, puis mettre à jour les enregistrements dans la base de données.

### 2. Lancer les tests unitaires

Pour vérifier le bon fonctionnement de l'application, tu peux exécuter les tests unitaires via PHPUnit. Pour cela, utilise la commande suivante :

   ```bash
  docker-compose exec app php vendor/bin/phpunit tests/InvoiceParserTest.php
   ```

Pour exécuter tous les tests dans le projet, tu peux utiliser :

   ```bash
  docker-compose exec app php vendor/bin/phpunit
   ```

Modifications apportées:

Séparation du traitement JSON et CSV : Le code a été refactorisé pour séparer clairement le traitement des fichiers JSON et CSV dans des méthodes dédiées. Cette séparation respecte le principe de responsabilité unique (SRP) du SOLID, permettant ainsi une meilleure lisibilité et une gestion des erreurs plus propre.

Ajout des tests unitaires : Des tests ont été ajoutés pour garantir que le InvoiceParser fonctionne correctement et que tout changement futur n'introduise pas de régressions. Les tests couvrent les différents cas de figure, y compris les scénarios avec des fichiers JSON et CSV. Cela respecte les bonnes pratiques de développement piloté par les tests (TDD).

Gestion des erreurs améliorée : La gestion des erreurs a été renforcée, notamment avec des messages d'erreur explicites si le fichier a une extension non supportée, ou si un autre problème survient lors du parsing. Cela permet de mieux gérer les exceptions et d'éviter des plantages brutaux du système.

Centralisation des extensions de fichiers via FileExtension : Une nouvelle classe FileExtension a été introduite pour centraliser la gestion des extensions de fichiers. Cela permet d'ajouter facilement de nouvelles extensions sans modifier le code existant, respectant ainsi le principe Open/Closed du SOLID.

Suggestions d'améliorations :

Encapsulation des données : Ajouter des getters et setters dans l’entité Invoice pour sécuriser l'accès aux propriétés et respecter le principe d'encapsulation, ce qui empêche l'accès direct aux données.

Requêtes SQL flexibles avec QueryBuilder : Remplacer les requêtes SQL écrites en dur par l’utilisation de QueryBuilder pour rendre les requêtes plus modulables, sécurisées et faciles à maintenir.

Ajout de logs : Ajouter des logs pour suivre l'exécution du programme et faciliter le débogage en cas d'erreurs, en s'appuyant sur le principe de l'observabilité pour améliorer la traçabilité et le suivi des actions.