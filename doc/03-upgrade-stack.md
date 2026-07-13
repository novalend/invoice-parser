# 03 — Montée de version de la stack

## Raison

Le projet reposait sur Symfony 6.4 / PHP 8.1 / Doctrine DBAL 3, avec un
`Dockerfile` mono-stage figé sur `php:8.2-fpm` (image FPM inutile pour une
application CLI) et un `docker-compose.yml` unique mélangeant dev et prod.

## But

Repartir sur des versions à jour et supportées, et une chaîne Docker propre,
reproductible et distinguant clairement dev et prod.

## Versions

| Composant | Avant | Après |
|-----------|-------|-------|
| PHP | `>=8.1` | `>=8.4` |
| Symfony (console, framework…) | `6.4.*` | `8.1.*` |
| Doctrine DBAL | `^3` | `^4` |
| Doctrine Bundle | `^2.13` | `^3.2` |
| PHPUnit | `^9` | `^11.5` (+ `symfony/phpunit-bridge`) |

`doctrine/annotations` a été retiré : le mapping se fait entièrement par
**attributs PHP**.

## Docker — `Dockerfile` multi-stage

Une seule image, plusieurs cibles :

- **`base`** — PHP CLI Alpine + extensions (`pdo_pgsql`, `intl`, `opcache`,
  `zip`) + Composer.
- **`build`** — `composer install --no-dev`, autoloader optimisé
  (`--classmap-authoritative`). Les manifestes sont copiés en premier pour
  profiter du cache de couches.
- **`dev`** — code monté en volume, ajoute `xdebug` et `hyperfine` (benchmark).
- **`prod`** — image minimale : seul l'app buildé, OPcache réglé
  (`validate_timestamps=0`), exécution en **utilisateur non-root**,
  `ENTRYPOINT ["php", "bin/console"]`.

## Docker Compose — 3 fichiers

- **`docker-compose.yml`** — base commune (app + PostgreSQL 16-alpine), avec
  *healthcheck* `pg_isready` et `depends_on: condition: service_healthy`.
- **`docker-compose.override.yml`** — dev, **auto-chargé** : cible `dev`,
  bind-mount du code, stack d'observabilité (voir
  [doc 04](04-observabilite-postgres.md)), port DB exposé en `5433`.
- **`docker-compose.prod.yml`** — prod, chargé explicitement (`-f`) : pas de
  volume de code, pas de port DB exposé, parser lancé comme *job* à la demande.

Un `.dockerignore` a été ajouté pour alléger le contexte de build.

## Base de données

- `config/packages/doctrine.yaml` réécrit : mapping par attributs sur
  `App\Invoice\Entity`, IDENTITY PostgreSQL, cache de requêtes/résultats en
  prod, suffixe `_test` en environnement de test.
- Migrations : `Version20260711231637` (création de la table `invoice` en
  IDENTITY), `Version20260712120000` (`amount` float → `amount_cents` int) puis
  `Version20260713120000` (ajout de `invoice_date`, `created_at`, `updated_at`
  et de l'index d'identité unique — voir [doc 02](02-parsing-persistance.md)).
