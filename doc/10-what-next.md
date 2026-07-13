# 10 — Et après ? (roadmap produit & finance)

## 1. Bonnes pratiques finance (correctness d'abord)

### 1.1 Devises : le bug des monnaies « zéro décimale » ⚠️
`Money::toCents()` multiplie toujours par 100. C'est **faux** pour les devises
qui n'ont pas 2 décimales :
- **JPY, KRW** → 0 décimale (¥1000 = 1000 minor units, pas 100 000) ;
- **BHD, KWD, TND** → 3 décimales.

➡️ Rendre l'exposant dépendant de la devise (norme **ISO 4217**). Introduire un
enum `Currency` (au lieu du `string` libre actuel), porteur du nombre de
décimales, et une politique d'arrondi explicite (`ROUND_HALF_EVEN` / *banker's
rounding*, standard comptable).

### 1.2 Validation stricte à l'entrée
Un import finance ne doit **jamais** avaler une ligne douteuse silencieusement.
Aujourd'hui un montant non numérique devient `0` et une devise inconnue passe.
➡️ Valider : devise ∈ ISO 4217, montant > 0 (ou signe explicite), date parsable,
nom non vide. Ligne invalide → **rejet tracé** (fichier de rejets + compteur),
pas d'insertion partielle silencieuse.

### 1.3 Piste d'audit & immuabilité
En comptabilité, une écriture passée ne se modifie pas : on **contre-passe**.
Le mode `update` actuel écrase `amount`/`currency` en place — inacceptable pour
un livre de comptes.
➡️ Table `invoice` en **append-only** + table d'audit (`invoice_history` ou
event log) conservant chaque version avec `valid_from`/`valid_to`
(*bi-temporalité*). Qui a importé quoi, quand, depuis quel fichier (`import_batch`).

### 1.4 Identité métier robuste
La clé actuelle `(name, amount_cents, currency, invoice_date)` est fragile : deux
vraies factures identiques le même jour fusionnent à tort ; un `name` mal
orthographié crée un doublon.
➡️ Introduire un **numéro de facture** (`invoice_number` / `id_externe`) et un
**tiers** (entité `Partner`/`Customer`), clé unique = `(partner_id,
invoice_number)`. C'est l'identité comptable réelle.

### 1.5 Modèle comptable minimal
Pour être utile au métier : montant **HT / TVA / TTC**, taux de TVA, date
d'échéance (`due_date`), statut (`draft/sent/paid/overdue/cancelled`), et un
contrôle `HT + TVA = TTC` à l'import.

## 2. Nouvelles fonctionnalités

| Feature | Valeur métier |
|---------|---------------|
| Rapport de réconciliation | À chaque import : `X lues, Y insérées, Z rejetées, N doublons` (JSON + code retour). Traçabilité et intégration CI/ETL. |
| Rejets exportés | `data/rejects/<batch>.csv` avec la raison par ligne, rejouable après correction. |
| Multi-devise + taux | Stocker la devise d'origine **et** un montant converti (devise pivot) avec le taux et sa date — jamais de conversion « en dur ». |
| Commande `app:report` | Totaux par devise / partenaire / période, en lecture seule. |
| Dry-run (`--dry-run`) | Valider un fichier sans écrire — indispensable avant un import de prod. |
| Idempotence par batch | `import_batch_id` unique → rejouer un fichier déjà traité est un no-op explicite et tracé. |

## 3. Performance & efficience (gros volumes)

- **`COPY` plutôt que `INSERT` multi-lignes.** Pour charger 1M+ de lignes,
  `COPY FROM STDIN` (via `pgloader`/DBAL streaming) est bien plus rapide que des
  `INSERT ... VALUES`. Pattern : `COPY` vers une **table de staging `UNLOGGED`**,
  puis `INSERT ... SELECT ... ON CONFLICT` (merge) vers la table finale.
- **Index ciblés.** Vérifier que la clé d'identité et les colonnes de report
  (partenaire, date) sont indexées ; sur très gros historique, **partitionner
  `invoice` par période** (`invoice_date` mensuel/annuel).
- **Parallélisme d'import.** Découper un gros fichier et importer les tranches en
  parallèle (plusieurs workers), la déduplication finale restant garantie par
  `ON CONFLICT`.
- **Observabilité continue.** S'appuyer sur PgHero / `pg_stat_statements` (déjà
  en place, voir [doc 04](04-observabilite-postgres.md)) pour suivre les requêtes
  lentes après chaque évolution, et garder `make bench` dans la CI comme
  garde-fou de non-régression de perf.
- **Batch size adaptatif.** Le calibrer selon le nombre de colonnes (limite
  65535 paramètres) au lieu d'une constante figée.
