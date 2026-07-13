# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A Symfony 8.1 / PHP 8.4 console application that parses invoice files (JSON and
TSV) and writes them into PostgreSQL via Doctrine. The single entry point is the
`app:parse` command. There is no HTTP surface.

Authoritative, up-to-date documentation lives in `doc/` (French, numbered
`01`–`08`) — read it before large changes. **`README.md` is stale** (references
a `docker-compose` workflow and a `tests/InvoiceParserTest.php` that no longer
exist); trust `doc/` and this file over it.

## Commands

Two ways to run everything: inside Docker (matches the Makefile / CI) or locally
(PHP 8.4 + a reachable Postgres). The Makefile targets wrap `docker compose exec -T app …`.

```bash
# Run the importer (defaults to data/invoices.json + data/invoices.csv)
php bin/console app:parse
php bin/console app:parse --mode=update            # update rows matched by name
php bin/console app:parse path/to/file.json        # explicit files

# Tests
php vendor/bin/phpunit                              # all tests
php vendor/bin/phpunit --exclude-group integration  # unit only (no DB needed)
php vendor/bin/phpunit --group integration          # integration only (needs Postgres app_test)
php vendor/bin/phpunit --filter testInsertBinds…    # a single test by name

# Quality gate (see doc/08-qualite-code.md)
composer lint          # cs-check + phpstan (read-only)
composer phpstan       # PHPStan level 8
composer cs-fix        # apply PHP-CS-Fixer style
composer rector-fix    # apply Rector refactors

# Docker equivalents
make up / make down / make migrate / make test / make lint
```

Integration tests are marked `#[Group('integration')]` and require a real
PostgreSQL `app_test` database (they build the schema with `SchemaTool` and
exercise real SQL). Run `--exclude-group integration` when no DB is available.

## Architecture

The code is **feature-first** under `src/Invoice/`, not layered by technical
type. The import pipeline is the core, and understanding it requires reading
several files together:

1. **`Command/ParseInvoicesCommand.php`** (`app:parse`) — resolves file paths,
   validates the `--mode` against `WriteMode`, and delegates each file to the
   importer.
2. **`Import/InvoiceImporter.php`** — receives all parsers via
   `#[AutowireIterator('app.invoice_file_parser')]` and delegates to the first
   whose `supports()` returns true. Parsers are auto-tagged by the `_instanceof`
   rule in `config/services.yaml` — **implementing `InvoiceFileParser` is all it
   takes to register a new format** (see `doc/07-add-new-parser.md`).
3. **`Import/Parser/*`** — each parser `yield`s `InvoiceData` value objects
   (generators, so large files stream rather than load fully).
4. **`Import/InvoiceWriter.php`** — batches `InvoiceData` and flushes each batch
   as one multi-row SQL statement inside a single transaction.

Key design decisions that are easy to violate accidentally:

- **The writer bypasses the ORM entirely.** It uses raw DBAL
  (`Connection::executeStatement`) with parameterized, batched multi-row
  statements for throughput (N rows = ceil(N/batchSize) round-trips). The
  Doctrine `Entity` exists only to own the schema/migrations — it is **not** used
  for writes. Don't "simplify" the writer to `EntityManager::persist`.
- **Money is integer minor units ("cents") everywhere** — never floats. Parsers
  convert via `Model/Money::toCents()`; the column is `amount_cents`. `InvoiceData`
  and `Invoice` both carry `amountCents:int`.
- **Imports are idempotent.** A row's identity is the tuple
  `(name, amount_cents, currency, invoice_date)`, enforced by a unique constraint
  and `INSERT … ON CONFLICT DO NOTHING`. Re-running an import inserts nothing new.
  Caveat: a NULL `invoice_date` never conflicts in Postgres, so dateless rows
  always insert.
- **`WriteMode`**: `insert` (idempotent append, default) vs `update` (bulk
  `UPDATE … FROM (VALUES …)` matched by `name`).
- **`Model/` holds immutable value objects** (`InvoiceData`, `Money`), decoupled
  from both file formats and the entity. `InvoiceData` normalizes a blank date to
  `null`. These, plus the `Entity` and `WriteMode` enum, are excluded from the
  service container in `config/services.yaml`.

## Format gotchas

- The two shipped formats have **different schemas**, and the parser picks by
  extension:
  - JSON uses French keys: `montant`, `devise`, `nom`, `date`.
  - `data/invoices.csv` is **tab-separated, not comma-separated**, with column
    order `amount, currency, name, date` (no header row).
- `bin/generate-invoices.php` generates large synthetic datasets for benchmarking
  (`make bench-heavy`); it writes to `data/bench/` and never touches the fixtures
  the tests depend on.

## Conventions

- `declare(strict_types=1)` in every file; `final` classes; `readonly` where
  possible; typed constants. Global symbols stay fully-qualified (`\Throwable`,
  not an `use` import) — PHP-CS-Fixer and Rector are configured to preserve this.
- Tool configs are versioned as `*.dist` (`phpstan.dist.neon`,
  `.php-cs-fixer.dist.php`); local overrides (`phpstan.neon`, `.php-cs-fixer.php`)
  are gitignored. PHPStan runs at **level 8 with no baseline** — fix the type
  issue, don't add `@phpstan-ignore`.
- After changing `src/`, run `composer lint` before considering work done.
