# 05 — Tests

## Raison

L'ancien projet n'avait qu'un fichier `tests/InvoiceParserTest.php` couvrant
une classe intestable (SQL concaténé, tout dans une méthode). La refonte, qui
introduit des composants isolés, permet enfin une vraie couverture.

## But

Vérifier chaque brique en isolation (unitaire) **et** valider le SQL
spécifique à PostgreSQL contre une vraie base (intégration).

## Structure

```
tests/
├── bootstrap.php                                   # force APP_ENV=test tôt
└── Invoice/
    ├── Command/ParseInvoicesCommandTest.php        # commande app:parse
    ├── Model/MoneyTest.php                          # conversion cents
    └── Import/
        ├── InvoiceImporterTest.php                 # sélection de parser
        ├── InvoiceWriterTest.php                    # writer (Connection mockée)
        ├── InvoiceWriterIntegrationTest.php         # writer sur vraie PG
        └── Parser/
            ├── CsvInvoiceParserTest.php
            └── JsonInvoiceParserTest.php
```

## Points clés

- **Unitaires** : parsers, `Money`, `InvoiceImporter` (choix du bon parser),
  `InvoiceWriter` avec `Connection` mockée, et la commande.
- **Intégration** (`InvoiceWriterIntegrationTest`, groupe `integration`) :
  s'exécute contre une vraie base `app_test`. C'est le seul moyen de prouver
  que le SQL `UPDATE ... FROM (VALUES ...)` est valide, que l'appariement par
  `name` ne touche que les bonnes lignes, et que l'échec en milieu de
  transaction déclenche bien un rollback.
  - lancer seulement l'intégration : `phpunit --group integration`
  - l'exclure : `phpunit --exclude-group integration`

## Configuration PHPUnit

`phpunit.xml.dist` migré en schéma PHPUnit 11 : `cacheDirectory`,
`beStrictAboutOutputDuringTests`, bloc `<source>` (remplace `<coverage>`),
extension `Symfony\Bridge\PhpUnit\SymfonyExtension`. `APP_ENV=test` est forcé
dans `tests/bootstrap.php` (et non via `<php>`) car PHPUnit applique ces
variables *après* le bootstrap — trop tard pour `Dotenv::bootEnv`.

## Lancer

```bash
make test          # toute la suite
make test ... --exclude-group integration   # sans la base
```
