# 02 — Cœur métier : parsing & persistance

## Raison

Le parser d'origine posait trois problèmes majeurs :

1. **Injection SQL** — les valeurs étaient concaténées dans la requête :
   `"UPDATE invoice SET amount = {$m} WHERE name = '{$n}'"`.
2. **Performance** — une requête SQL exécutée **par ligne** de fichier.
3. **Précision** — montants stockés en `float` (`DOUBLE PRECISION`), sujets à la
   dérive du binaire flottant (`0.1 + 0.2 !== 0.3`).

Le décodage JSON était de plus fait « à la main » (`preg_split`, détection de
`montant`/`nom` avec `str_contains`), fragile au moindre changement de format.

## But

Un pipeline de lecture robuste et des écritures sûres, paramétrées et rapides.

## Ce qui a changé

### Parsers (`Import/Parser/`)
- **JSON** : `json_decode` avec `JSON_THROW_ON_ERROR`, clés françaises
  (`nom`, `montant`, `devise`, `date`).
- **CSV** : `str_getcsv` en tab-separated, ordre de colonnes
  `montant, devise, nom, date`.
- Les deux renvoient un **générateur** (`yield`) d'`InvoiceData` → empreinte
  mémoire constante même sur de gros fichiers.
- Erreurs de lecture/décodage → `RuntimeException` explicite.

### Montants en cents (`Model/Money.php`)
- `Money::toCents(670.43)` → `67043` (entier), arrondi au centime, entrée non
  numérique → `0`.
- Stocké en colonne `amount_cents INT` (voir migration `Version20260712120000`
  qui convertit l'ancienne colonne `amount` flottante).

### Écriture par lots (`Import/InvoiceWriter.php`)
- **Requêtes paramétrées** (prepared statements) → injection SQL impossible.
- **Batch** : les lignes sont accumulées (`batchSize`, défaut 1000) puis
  écrites en **une seule requête multi-lignes**. Coût : `ceil(N / batchSize)`
  aller-retours au lieu de `N`.
- **Transaction unique** avec `rollBack` en cas d'erreur → tout ou rien.
- Deux modes (`WriteMode`) :
  - `insert` : `INSERT INTO invoice (...) VALUES (...),(...),...`
  - `update` : `UPDATE ... FROM (VALUES ...)` en une passe, appariement par
    `name` (la 1ʳᵉ ligne porte les casts `::text/::integer` pour que PostgreSQL
    infère les types).
- Garde-fou : lot plafonné à 20000 lignes (limite PG de 65535 paramètres liés,
  3 par ligne).

### Champs de la facture & idempotence
- La colonne `date` des fichiers source est désormais persistée en
  `invoice_date` (type `DATE`, nullable ; une valeur vide est normalisée en
  `null` par le value object `InvoiceData`).
- Deux horodatages d'audit : `created_at` et `updated_at`, posés par la base
  (`NOW()` / `CURRENT_TIMESTAMP`) — un lot partage donc un timestamp cohérent.
  `updated_at` est réécrit à chaque `UPDATE`.
- **Import idempotent.** Un index unique
  `(name, amount_cents, currency, invoice_date)` définit l'identité d'une
  facture. En mode `insert`, le writer utilise `INSERT ... ON CONFLICT DO
  NOTHING` : réimporter les mêmes données n'insère rien (les doublons sont
  **ignorés silencieusement**). Le nombre renvoyé par la commande reflète alors
  les seules lignes réellement insérées.
  - *Nota* : une `invoice_date` `NULL` n'entre jamais en conflit
    (`NULL != NULL` en PostgreSQL) ; les lignes sans date sont donc toujours
    insérées. Les données livrées portent toujours une date.
- Migration associée : `Version20260713120000` (ajout des colonnes + index
  d'identité).

### Orchestration (`Import/InvoiceImporter.php`)
Choisit le parser compatible avec le fichier, puis passe le flux parsé au
writer. Renvoie le nombre de lignes affectées.

### Commande (`Command/ParseInvoicesCommand.php`)
- Arguments : liste de fichiers (défaut `data/invoices.json`,
  `data/invoices.csv`).
- Option `--mode` / `-m` : `insert` (défaut) ou `update`.
- Sortie `SymfonyStyle` (succès/erreurs), codes de retour propres
  (`SUCCESS` / `INVALID` / `FAILURE`).
