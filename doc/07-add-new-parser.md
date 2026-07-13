# 07 — Ajouter un nouveau parser (exemple : XML)

## Principe

Grâce à l'architecture par contrat (voir [doc 01](01-architecture.md)),
supporter un nouveau format ne demande **aucune modification** de
`InvoiceImporter`, `InvoiceWriter` ni de la commande. Il suffit de :

1. créer une classe qui implémente `InvoiceFileParser` ;
2. laisser l'auto-tagging faire le reste.

Le parser est automatiquement collecté (`_instanceof` →
`app.invoice_file_parser` dans `config/services.yaml`) puis injecté dans
l'importer via `#[AutowireIterator]`. L'importer délègue au premier parser dont
`supports()` renvoie `true`.

## Le contrat à respecter

```php
interface InvoiceFileParser
{
    public function supports(string $filePath): bool;

    /** @return iterable<InvoiceData> */
    public function parse(string $filePath): iterable;
}
```

Règles :
- `supports()` : renvoyer `true` uniquement pour l'extension gérée.
- `parse()` : renvoyer un flux d'`InvoiceData` (utiliser `yield` → mémoire
  constante sur gros fichiers).
- Montants convertis en cents via `Money::toCents()`.
- Erreur de lecture/décodage → `\RuntimeException` explicite.

## Exemple : parser XML

Format supposé :

```xml
<factures>
    <facture>
        <nom>ACME</nom>
        <montant>670.43</montant>
        <devise>EUR</devise>
        <date>2026-07-13</date>
    </facture>
    <!-- ... -->
</factures>
```

Fichier : `src/Invoice/Import/Parser/XmlInvoiceParser.php`

```php
<?php

declare(strict_types=1);

namespace App\Invoice\Import\Parser;

use App\Invoice\Model\InvoiceData;
use App\Invoice\Model\Money;

/**
 * Parses the XML invoice format (French tags: nom, montant, devise, date).
 */
final class XmlInvoiceParser implements InvoiceFileParser
{
    public function supports(string $filePath): bool
    {
        return str_ends_with(strtolower($filePath), '.xml');
    }

    public function parse(string $filePath): iterable
    {
        $raw = @file_get_contents($filePath);
        if ($raw === false) {
            throw new \RuntimeException(sprintf('Unable to read file "%s".', $filePath));
        }

        // Désactive l'expansion d'entités (protège contre les attaques XXE),
        // et transforme les erreurs libxml en exception plutôt qu'en warning.
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = new \SimpleXMLElement($raw, \LIBXML_NONET);
        } catch (\Exception $e) {
            throw new \RuntimeException(
                sprintf('Invalid XML in "%s": %s', $filePath, $e->getMessage()),
                0,
                $e,
            );
        } finally {
            libxml_use_internal_errors($previous);
        }

        foreach ($xml->facture as $row) {
            yield new InvoiceData(
                name: (string) $row->nom,
                amountCents: Money::toCents((string) $row->montant),
                currency: (string) $row->devise,
                date: isset($row->date) ? (string) $row->date : null,
            );
        }
    }
}
```

C'est tout côté code : `config/services.yaml` tagge déjà toute classe
implémentant `InvoiceFileParser`, donc `XmlInvoiceParser` est pris en compte
sans configuration supplémentaire.

## Utilisation

```bash
php bin/console app:parse data/invoices.xml
php bin/console app:parse data/invoices.xml --mode=update
```

## Tester le nouveau parser

Ajouter `tests/Invoice/Import/Parser/XmlInvoiceParserTest.php`, sur le modèle
de `JsonInvoiceParserTest` / `CsvInvoiceParserTest` :

- un fichier XML valide → produit les bons `InvoiceData` (nom, cents, devise) ;
- un XML mal formé → lève une `\RuntimeException` ;
- `supports()` : `true` pour `.xml`, `false` pour `.json` / `.csv`.

## Points d'attention

- **Sécurité** : toujours désactiver le réseau (`LIBXML_NONET`) et ne pas
  activer le chargement d'entités externes (défense contre XXE).
- **Précision** : passer par `Money::toCents()` ; ne jamais stocker un `float`.
- **Ordre des parsers** : si deux parsers pouvaient accepter la même extension,
  le premier collecté gagne. Garder les `supports()` mutuellement exclusifs.
