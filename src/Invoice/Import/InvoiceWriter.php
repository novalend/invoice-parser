<?php

declare(strict_types=1);

namespace App\Invoice\Import;

use App\Invoice\Model\InvoiceData;
use Doctrine\DBAL\Connection;

/**
 * Persists parsed invoices with batched, multi-row statements inside a single
 * transaction — built for large files.
 *
 * Two write modes (see {@see WriteMode}):
 *  - Insert: appends rows with `INSERT INTO invoice (...) VALUES (...),(...),...`.
 *    The insert is IDEMPOTENT: `ON CONFLICT DO NOTHING` on the identity tuple
 *    (name, amount_cents, currency, invoice_date) silently skips rows that
 *    already exist, so re-running an import inserts nothing new.
 *  - Update: updates the amount/currency of existing rows matched by name with
 *    a single `UPDATE ... FROM (VALUES ...)` per batch.
 *
 * created_at / updated_at are stamped by the database (`NOW()`), so every row in
 * a batch shares one consistent timestamp and no clock value is bound as a param.
 *
 * Rows are accumulated up to {@see $batchSize} and flushed as one statement, so
 * a file of N rows costs ceil(N / batchSize) round-trips instead of N. SQL is
 * parameterized (prepared statements), so injection is not possible.
 */
final class InvoiceWriter
{
    /** PostgreSQL caps a statement at 65535 bind params; at 4/row that is ~16k rows. */
    private const MAX_BATCH_SIZE = 16000;

    private readonly int $batchSize;

    public function __construct(
        private readonly Connection $connection,
        int $batchSize = 1000,
    ) {
        $this->batchSize = max(1, min($batchSize, self::MAX_BATCH_SIZE));
    }

    /**
     * @param iterable<InvoiceData> $invoices
     *
     * @return int number of rows affected (inserted or updated); on insert this
     *             excludes rows skipped as duplicates
     */
    public function write(iterable $invoices, WriteMode $mode = WriteMode::Insert): int
    {
        $affected = 0;
        /** @var list<InvoiceData> $batch */
        $batch = [];

        $this->connection->beginTransaction();

        try {
            foreach ($invoices as $invoice) {
                $batch[] = $invoice;

                if (\count($batch) >= $this->batchSize) {
                    $affected += $this->flush($batch, $mode);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $affected += $this->flush($batch, $mode);
            }

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();

            throw $e;
        }

        return $affected;
    }

    /**
     * @param list<InvoiceData> $batch
     */
    private function flush(array $batch, WriteMode $mode): int
    {
        return match ($mode) {
            WriteMode::Insert => $this->flushInsert($batch),
            WriteMode::Update => $this->flushUpdate($batch),
        };
    }

    /**
     * Inserts the batch in one statement, skipping rows whose identity tuple
     * already exists (idempotent import). NOTE: a NULL invoice_date never
     * conflicts (NULL != NULL in PostgreSQL), so dateless rows are always
     * inserted — the shipped data always carries a date.
     *
     * @param list<InvoiceData> $batch
     */
    private function flushInsert(array $batch): int
    {
        $rowPlaceholders = implode(', ', array_fill(0, \count($batch), '(?, ?, ?, ?, NOW(), NOW())'));

        $sql = 'INSERT INTO invoice (name, amount_cents, currency, invoice_date, created_at, updated_at) '
            . 'VALUES ' . $rowPlaceholders . ' '
            . 'ON CONFLICT (name, amount_cents, currency, invoice_date) DO NOTHING';

        return (int) $this->connection->executeStatement($sql, $this->flattenParams($batch));
    }

    /**
     * Bulk-updates every row in the batch in one statement, matched by name.
     * The first VALUES row carries explicit casts so PostgreSQL infers the
     * column types (an all-placeholder VALUES list would default to text).
     *
     * @param list<InvoiceData> $batch
     */
    private function flushUpdate(array $batch): int
    {
        $rows = [];
        foreach ($batch as $i => $_) {
            $rows[] = 0 === $i ? '(?::text, ?::integer, ?::text, ?::date)' : '(?, ?, ?, ?)';
        }

        $sql = 'UPDATE invoice AS i '
            . 'SET amount_cents = v.amount_cents, currency = v.currency, '
            . 'invoice_date = v.invoice_date, updated_at = NOW() '
            . 'FROM (VALUES ' . implode(', ', $rows) . ') AS v(name, amount_cents, currency, invoice_date) '
            . 'WHERE i.name = v.name';

        return (int) $this->connection->executeStatement($sql, $this->flattenParams($batch));
    }

    /**
     * Flattens a batch into a positional bind-parameter list:
     * [name, cents, currency, date, ...].
     *
     * @param list<InvoiceData> $batch
     *
     * @return list<string|int|null>
     */
    private function flattenParams(array $batch): array
    {
        $params = [];
        foreach ($batch as $invoice) {
            $params[] = $invoice->name;
            $params[] = $invoice->amountCents;
            $params[] = $invoice->currency;
            $params[] = $invoice->date;
        }

        return $params;
    }
}
