-- Runs once, on a fresh data volume, before the DB accepts connections.
-- Registers the pg_stat_statements view that PgHero reads for query stats.
-- (shared_preload_libraries is set via the postgres command flags in
--  docker-compose.override.yml — both are required.)
CREATE EXTENSION IF NOT EXISTS pg_stat_statements;
