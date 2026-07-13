# Documentation — branche `fix/update-invoice-parser`

Cette branche est une refonte complète du projet **Invoice Parser**. Le code
d'origine « fonctionnait » mais était non maintenable et non sécurisé (SQL
concaténé, parsing à la main, une seule classe fourre-tout). L'objectif : une
base propre, testée, performante et prête pour la production.

## Sommaire

| Doc | Sujet |
|-----|-------|
| [01 — Architecture](01-architecture.md) | Passage à une architecture *feature-first* |
| [02 — Cœur métier (parsing & persistance)](02-parsing-persistance.md) | Réécriture des parsers, écriture par lots, montants en cents |
| [03 — Montée de version (stack)](03-upgrade-stack.md) | Symfony 8.1 / PHP 8.4 / Doctrine 4, Docker multi-stage |
| [04 — Observabilité PostgreSQL](04-observabilite-postgres.md) | Pourquoi `pg_stat_statements` + PgHero |
| [05 — Tests](05-tests.md) | Nouveau dossier `tests/`, unitaires + intégration |
| [06 — Makefile](06-makefile.md) | Raccourcis dev, benchmark, observabilité |
| [07 — Ajouter un parser](07-add-new-parser.md) | Guide : supporter un nouveau format (exemple XML) |
| [08 — Qualité de code](08-qualite-code.md) | PHPStan, PHP-CS-Fixer, Rector : analyse statique et style |
| [09 — Travailler avec l'IA](09-work-with-ai.md) | Claude Code + skills : contexte, déclenchement, exemples |
| [10 — Et après ?](10-what-next.md) | Roadmap produit & finance : features, bonnes pratiques comptables, performance |

## En un coup d'œil

- **Avant** : `src/Service/InvoiceParser.php` — une classe, parsing manuel
  ligne par ligne, requêtes `UPDATE ... amount = {$m}` concaténées (injection
  SQL), une requête par ligne, montants en `float`.
- **Après** : découpage par domaine `Invoice/`, parsers par format branchés
  automatiquement, écriture par lots transactionnelle et paramétrée, montants
  en entiers (cents), modes `insert`/`update`, suite de tests, outillage Docker
  et observabilité.
