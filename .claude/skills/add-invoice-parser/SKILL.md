---
name: add-invoice-parser
description: Add support for a new invoice file format (e.g. XML, YAML, a second CSV dialect). Use whenever the user wants to parse a new file type into invoices, mentions "new parser", "support .xml/.yaml/etc", or "read this format". Creates the parser class + its test following the project's contract.
---

# Add a new invoice parser

New formats plug in via a contract — **no change to `InvoiceImporter`,
`InvoiceWriter`, or the command is ever needed**. A class implementing
`InvoiceFileParser` is auto-tagged (`_instanceof` → `app.invoice_file_parser` in
`config/services.yaml`) and collected by the importer, which delegates to the
first parser whose `supports()` returns true.

Reference: `doc/07-add-new-parser.md`. Existing examples:
`src/Invoice/Import/Parser/{JsonInvoiceParser,CsvInvoiceParser}.php`.

## Steps

1. **Ask for the format** if not given: file extension + field mapping (which
   source field → name / amount / currency / date). Show one sample record.
2. **Create** `src/Invoice/Import/Parser/{Format}InvoiceParser.php`.
3. **Create** `tests/Invoice/Import/Parser/{Format}InvoiceParserTest.php`.
4. **Verify**: `composer lint && php vendor/bin/phpunit --exclude-group integration`.

## Non-negotiable rules

- `supports()` returns true **only** for the handled extension; keep it mutually
  exclusive with existing parsers (first match wins).
- `parse()` is a generator (`yield`) → constant memory on large files.
- Amounts always go through `Money::toCents()` — never store a float.
- Read/decode failure → throw an explicit `\RuntimeException` (wrap the cause).
- `final` class, `declare(strict_types=1)`, global symbols stay FQCN (`\RuntimeException`).
- For markup/serialized formats (XML/YAML), disable external entities/network
  (XXE): e.g. `new \SimpleXMLElement($raw, \LIBXML_NONET)`.

## Parser template

```php
<?php

declare(strict_types=1);

namespace App\Invoice\Import\Parser;

use App\Invoice\Model\InvoiceData;
use App\Invoice\Model\Money;

/**
 * Parses the {FORMAT} invoice format.
 */
final class {Format}InvoiceParser implements InvoiceFileParser
{
    public function supports(string $filePath): bool
    {
        return str_ends_with(strtolower($filePath), '.{ext}');
    }

    public function parse(string $filePath): iterable
    {
        $raw = @file_get_contents($filePath);
        if (false === $raw) {
            throw new \RuntimeException(\sprintf('Unable to read file "%s".', $filePath));
        }

        // ... decode $raw; on failure throw \RuntimeException wrapping the cause ...

        foreach ($rows as $row) {
            yield new InvoiceData(
                name: (string) ($row['name'] ?? ''),
                amountCents: Money::toCents($row['amount'] ?? 0),
                currency: (string) ($row['currency'] ?? ''),
                date: isset($row['date']) ? (string) $row['date'] : null,
            );
        }
    }
}
```

## Test checklist (model on `JsonInvoiceParserTest`)

- valid file → yields the expected `InvoiceData` (name, cents, currency, date);
- malformed/unreadable input → throws `\RuntimeException`;
- `supports()` → true for the new extension, false for `.json` / `.csv`.

Use a fixture written to a temp path (`sys_get_temp_dir()`), or a small inline
string parsed via a temp file, matching the existing parser tests.
