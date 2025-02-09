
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
# Test Technique - Gestion de Contacts et de Lots

## Contexte et Projet

Ce projet sert de base pour un test technique d'une heure. L'objectif est de développer une application permettant de gérer des **contacts** et des **lots** associés. 

### Fonctionnalités de base attendues :
1. Les **contacts** peuvent être créés, lus, mis à jour et supprimés (CRUD).
2. Les **lots** peuvent être créés et associés à des contacts.
3. Le **frontend** (en Vue.js) doit communiquer avec le **backend** (en Symfony).
4. Une interface doit permettre d'associer un **lot** à un **contact** via le frontend.

![Logo de l'application](./Vite_App.png "Logo de l'application")



## Procédure d'installation

### Prérequis :
- Docker et Docker Compose
- Node.js (dans l'image Docker)
- Composer (dans l'image Docker pour Symfony)

### Étapes pour lancer l'application :

1. **Cloner le dépôt :**
   ```bash
   git clone <URL_DU_DEPOT>
   cd <NOM_DU_DEPOT>
   ```

2. **Lancer le conteneurs Docker SYMFONY :**
   ```bash
   docker-compose up --build
   ```

3. **Lancer le conteneurs Docker VUEJS :**
   ```bash
   cd vue-project/
   docker-compose up --build
   ```
   
5. **Configurer le backend Symfony :**

   - Accéder au conteneur backend :
      ```bash
      docker exec -it symfony_api_php bash
      ```

   - Installer les composants :
      ```bash
      composer install
      ```

    - Créer la base de donnée :
       ```bash
       php bin/console doctrine:database:create
       ```

    - Appliquer les migrations pour créer les tables :
      ```bash
      php bin/console doctrine:migrations:migrate
      ```

6. **Configurer le frontend Vue.js :**

   - (Optionnel) Se au conteneur Vue.js :
      ```bash
      docker exec -it <non_du_container> sh
      ```

7. **Accéder à l'application :**
   - Frontend : http://127.0.0.1:3000
   - Backend : http://127.0.0.1:8000


---

# Sujet du Test Technique
## Objectifs

1. Rendre possible toutes les actions classiques (CRUD) des contacts et des lots :

   - Backend : Implémenter les routes nécessaires pour les opérations CRUD sur les entités Contact et Lot.
   - Frontend : Créer des formulaires et des boutons pour les actions CRUD.

2. Créer et configurer l'entité Lot dans le système :

   - Ajouter une entité Lot côté backend avec Doctrine.
   - Configurer les relations nécessaires avec les contacts (Many-to-One ou Many-to-Many).

3. Modifier le frontend pour communiquer avec le backend :

   - Ajouter des appels API pour récupérer, créer, mettre à jour et supprimer des lots et des contacts.
   - Afficher les données des lots dans l’interface utilisateur.

4. Associer un lot à un contact via le frontend :
   - Ajouter un formulaire ou une interface pour permettre à l'utilisateur de lier un lot à un contact.



 Modifications apportées:

Séparation du traitement JSON et CSV : Le code a été refactorisé pour séparer clairement le traitement des fichiers JSON et CSV dans des méthodes dédiées. Cette séparation respecte le principe de responsabilité unique (SRP) du SOLID, permettant ainsi une meilleure lisibilité et une gestion des erreurs plus propre.

Ajout des tests unitaires : Des tests ont été ajoutés pour garantir que le InvoiceParser fonctionne correctement et que tout changement futur n'introduise pas de régressions. Les tests couvrent les différents cas de figure, y compris les scénarios avec des fichiers JSON et CSV. Cela respecte les bonnes pratiques de développement piloté par les tests (TDD).

Gestion des erreurs améliorée : La gestion des erreurs a été renforcée, notamment avec des messages d'erreur explicites si le fichier a une extension non supportée, ou si un autre problème survient lors du parsing. Cela permet de mieux gérer les exceptions et d'éviter des plantages brutaux du système.

Centralisation des extensions de fichiers via FileExtension : Une nouvelle classe FileExtension a été introduite pour centraliser la gestion des extensions de fichiers. Cela permet d'ajouter facilement de nouvelles extensions sans modifier le code existant, respectant ainsi le principe Open/Closed du SOLID.

Suggestions d'améliorations :

Encapsulation des données : Ajouter des getters et setters dans l’entité Invoice pour sécuriser l'accès aux propriétés et respecter le principe d'encapsulation, ce qui empêche l'accès direct aux données.

Requêtes SQL flexibles avec QueryBuilder : Remplacer les requêtes SQL écrites en dur par l’utilisation de QueryBuilder pour rendre les requêtes plus modulables, sécurisées et faciles à maintenir.

Ajout de logs : Ajouter des logs pour suivre l'exécution du programme et faciliter le débogage en cas d'erreurs, en s'appuyant sur le principe de l'observabilité pour améliorer la traçabilité et le suivi des actions.

....