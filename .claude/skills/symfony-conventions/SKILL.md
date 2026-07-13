---
name: symfony-conventions
description: The prototype/blueprint to follow when writing any new code in this Symfony CLI invoice project — new commands, services, value objects, parsers, or persistence. Use before adding a feature to src/ so the code matches the project's feature-first architecture and conventions. Not for UI/frontend (this is a command-line project).
---

# Symfony conventions — the prototype to follow

Read this before touching `src/`. It encodes how this project is built so new
code looks like existing code. Full rationale lives in `doc/01`–`doc/08` and
`CLAUDE.md`.

## Architecture: feature-first

Organize by domain feature, **not** by technical layer. Everything invoice-related
lives under `src/Invoice/`:

```
src/Invoice/
  Command/     # console entry points (app:*)
  Import/      # orchestration: Importer, Writer, WriteMode + Parser/ (one per format)
  Model/       # immutable value objects (InvoiceData, Money) — NOT services
  Entity/      # Doctrine entity — owns the schema only
  Repository/
```

A new feature area gets its own `src/<Feature>/` with the same sub-shape.

## The layering that matters

- **Command** = thin. Parse input, validate options against an enum, delegate to
  a service, format output with `SymfonyStyle`. No business logic.
- **Service** (e.g. `InvoiceImporter`) = orchestration. `final readonly`,
  constructor-injected dependencies, autowired.
- **Value objects** in `Model/` = immutable data, decoupled from both file
  formats and Doctrine. `final readonly`, normalize in the constructor.
- **Persistence** = raw DBAL, batched, transactional. See below.

## Non-negotiable patterns

- **`declare(strict_types=1)`** in every file.
- **`final`** classes; **`readonly`** wherever state never changes (services,
  VOs). Typed class constants (`private const array X = [...]`).
- **Global symbols stay fully-qualified**: `\Throwable`, `\RuntimeException`,
  `\sprintf` — do **not** add `use` imports for them. PHP-CS-Fixer + Rector are
  configured to preserve this; fighting it creates churn.
- **Money is integer minor units ("cents")** everywhere — never a `float`.
  Convert at the boundary with `Model/Money::toCents()`.
- **Persistence bypasses the ORM on purpose.** Writes use DBAL
  (`Connection::executeStatement`) with parameterized, batched multi-row
  statements inside one transaction — for throughput. The Doctrine entity exists
  only to own the schema/migrations. Do **not** rewrite writers to
  `EntityManager::persist`.
- **Idempotency**: row identity is a unique tuple + `INSERT … ON CONFLICT DO
  NOTHING`. Re-running an import must be a no-op.
- **Streaming**: parsers/readers over files use generators (`yield`) so memory
  stays constant on large inputs.
- **Autowiring**: rely on `_defaults: autowire/autoconfigure`. Collect a family
  of strategies with a tagged `_instanceof` rule + `#[AutowireIterator(...)]`
  (see how parsers register), rather than a manual registry.
- **Errors**: throw explicit `\RuntimeException`/`\InvalidArgumentException` with
  a message naming the offending input; wrap the original as `previous`.

## After writing code

Always run before calling it done:

```bash
composer lint                                   # PHP-CS-Fixer check + PHPStan level 8
php vendor/bin/phpunit --exclude-group integration
```

PHPStan runs at **level 8 with no baseline** — fix the type, never add
`@phpstan-ignore`. New behavior gets a unit test mirroring the boundary style in
`tests/` (mock the DBAL `Connection`; real-DB checks go in an
`#[Group('integration')]` test).
