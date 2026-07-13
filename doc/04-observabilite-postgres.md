# 04 — Observabilité PostgreSQL (pourquoi l'analyseur)

## Raison

La refonte introduit de l'écriture par lots dont l'intérêt est **la
performance**. Sans mesure, impossible de vérifier que les requêtes sont
réellement efficaces (bon usage des index, pas de requête lente cachée, pas de
plan de requête dégradé sur gros volume). Il fallait donc un moyen d'observer
ce que fait réellement PostgreSQL.

## But

Rendre visibles, en développement, les requêtes SQL exécutées, leur durée et
leur fréquence — pour profiler et détecter les régressions.

## Ce qui a été ajouté (dev uniquement)

### `pg_stat_statements`
Extension PostgreSQL qui agrège les statistiques de chaque requête (nombre
d'appels, temps total/moyen, lignes). Activée en deux temps :

- `docker/postgres/init/10-pg-stat-statements.sql` :
  `CREATE EXTENSION IF NOT EXISTS pg_stat_statements` (rejoué sur volume neuf).
- `docker-compose.override.yml` : `shared_preload_libraries=pg_stat_statements`
  + `pg_stat_statements.track=all`. Les deux sont requis.

### PgHero
Tableau de bord web (`http://localhost:8080`) branché sur
`pg_stat_statements` : requêtes lentes, usage/suggestions d'index, *bloat* des
tables. Service `pghero` déclaré dans l'override, donc **jamais** en prod.

### Journalisation des requêtes
`log_min_duration_statement=0` → chaque requête et sa durée sont journalisées
(consultable via `make db-log`).

## Utilisation

```bash
make up          # démarre app + db + pghero
make pghero      # rappelle l'URL du dashboard
make db-log      # suit les requêtes SQL en direct
make bench       # benchmark app:parse (hyperfine)
make bench-heavy # génère un gros dataset, seed, benchmark, restaure
```

Cet outillage est strictement local (override dev) : la prod
(`docker-compose.prod.yml`) n'embarque ni PgHero ni la journalisation
exhaustive.
