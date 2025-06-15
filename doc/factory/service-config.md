# Configuration Symfony :

Pour que la factory fonctionne avec l’autowiring, on utilise `!tagged_iterator`.

```yaml
App\Strategy\JsonParserStrategy:
    tags: ['app.invoice_parser']

App\Strategy\CsvParserStrategy:
    tags: ['app.invoice_parser']

App\Factory\InvoiceParserFactory:
    arguments:
        $strategies: !tagged_iterator app.invoice_parser
