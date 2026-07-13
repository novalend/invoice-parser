# 06 — Makefile

## Raison

Les commandes du projet (build, migrations, tests, benchmark) étaient de
longues lignes `docker compose exec ...` à retenir et à recopier. Source
d'erreurs et frein à l'onboarding.

## But

Un point d'entrée unique et auto-documenté pour toutes les tâches courantes.
`make help` liste les cibles disponibles.

## Cibles

### Stack
| Cible | Effet |
|-------|-------|
| `make up` | Démarre la stack dev (app, db, pghero) avec build |
| `make down` | Arrête la stack |
| `make build` | Build les images |
| `make reset-db` | Supprime le volume DB (rejoue l'init pg_stat_statements) |
| `make install` | `composer install` (dépendances dev) |
| `make migrate` | Exécute les migrations Doctrine |
| `make test` | Lance PHPUnit |

### Observabilité
| Cible | Effet |
|-------|-------|
| `make pghero` | Rappelle l'URL du dashboard PgHero |
| `make db-log` | Suit chaque requête SQL + sa durée |

### Performance
| Cible | Effet |
|-------|-------|
| `make bench` | Benchmark `app:parse` sur les fixtures (hyperfine) |
| `make bench-heavy` | Génère `COUNT` factures (défaut 10000), seed, benchmark, restaure les fixtures |

## Notes

- Variable `COUNT` surchargeable : `make bench-heavy COUNT=50000`.
- `bench-heavy` s'appuie sur `bin/generate-invoices.php`, qui écrit dans
  `data/bench/` et **ne touche jamais** `data/invoices.json` / `.csv` (les
  fixtures dont dépendent les tests) : elles sont sauvegardées puis restaurées
  automatiquement autour du benchmark.
