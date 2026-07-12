#!/usr/bin/env php
<?php

declare(strict_types=1);

/*
 * Dev-only dataset generator for benchmarking / stress-testing `app:parse`.
 *
 * Produces large invoice files in the EXACT formats the parser expects
 * (pretty-printed JSON with French keys; tab-separated CSV) plus a seed.sql
 * that populates matching `invoice` rows so the CSV UPDATEs actually land.
 *
 * Usage:
 *   php bin/generate-invoices.php [--count=N] [--out=DIR]
 *
 * Defaults: --count=10000 --out=data/bench
 *
 * NOTE: it writes to data/bench by design and NEVER touches data/invoices.json
 * or data/invoices.csv (the fixtures the test suite's "10 count" depends on).
 * `make bench-heavy` swaps them in temporarily and restores them afterwards.
 */

$opts = getopt('', ['count::', 'out::']);
$count = max(1, (int) ($opts['count'] ?? 10000));
$outDir = rtrim((string) ($opts['out'] ?? 'data/bench'), '/');

if (!is_dir($outDir) && !mkdir($outDir, 0777, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Cannot create output dir: {$outDir}\n");
    exit(1);
}

$currencies = ['EUR', 'USD', 'JPY', 'GBP'];
$date = '2025-02-03';

$rows = [];
for ($i = 1; $i <= $count; $i++) {
    $rows[] = [
        // Deterministic values (no randomness) → reproducible benchmarks.
        'name' => sprintf('Bench Name %06d', $i),
        'amount' => round(($i * 7.13) % 1000 + 0.42, 2),
        'currency' => $currencies[$i % 4],
    ];
}

/* ── JSON (keys: montant, devise, nom, date), pretty-printed ────────────────
   The parser emits one UPDATE per line containing "}", reads "montant"/"nom"
   via explode(": ", …). JSON_PRETTY_PRINT satisfies that line layout. */
$jsonPayload = array_map(static fn (array $r) => [
    'montant' => $r['amount'],
    'devise' => $r['currency'],
    'nom' => $r['name'],
    'date' => $date,
], $rows);

file_put_contents(
    "{$outDir}/invoices.json",
    json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
);

/* ── CSV (TAB-separated): amount, currency, name, date — no header ────────── */
$csv = '';
foreach ($rows as $r) {
    $csv .= implode("\t", [$r['amount'], $r['currency'], $r['name'], $date]) . "\n";
}
file_put_contents("{$outDir}/invoices.csv", $csv);

/* ── seed.sql: matching rows so CSV UPDATEs affect real data ───────────────
   `invoice.id` has no DB default, so ids are explicit. Names/amounts match
   the CSV branch (JSON names get wrapped in quotes by the parser — a known
   app quirk — so JSON UPDATEs execute but match 0 rows; timing still valid). */
$seed = "TRUNCATE TABLE invoice;\n";
$seed .= "INSERT INTO invoice (id, name, amount_cents, currency) VALUES\n";
$values = [];
foreach ($rows as $idx => $r) {
    $name = str_replace("'", "''", $r['name']);
    $cents = (int) round($r['amount'] * 100);
    $values[] = sprintf("(%d, '%s', %d, '%s')", $idx + 1, $name, $cents, $r['currency']);
}
$seed .= implode(",\n", $values) . ";\n";
file_put_contents("{$outDir}/seed.sql", $seed);

printf(
    "Generated %d records → %s/{invoices.json, invoices.csv, seed.sql}\n",
    $count,
    $outDir
);
